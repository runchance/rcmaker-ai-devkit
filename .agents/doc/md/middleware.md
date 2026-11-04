# 中间件

中间件处理请求前后流程。所有应用的实现类统一放 support/middleware，命名空间 support\middleware；应用、路径和静态分配写入 config/middleware.php，不另建 apps/{app}/middleware。

## JWT 鉴权：使用框架 Token

先按[Token 文档](md/module/token.md)配置 api guard 和部署密钥。support/middleware/ApiAuth.php：

```php
<?php
namespace support\middleware;

/** 验证 api guard；身份保存在当前请求，不保存在复用中间件对象。 */
class ApiAuth
{
    /** 捕获鉴权异常并返回固定 401；其他异常交给框架处理。 */
    public function handle($request, callable $next)
    {
        try {
            $claims = $request->token('api')->get();
        } catch (\RC\Exception\AuthException $error) {
            return $request->json(['error' => 'invalid_token'])
                ->withStatus(401)
                ->withHeader('WWW-Authenticate', 'Bearer realm="api"');
        }
        $request->auth = $claims;
        return $next($request);
    }
}
```

不返回底层异常消息，不仅在 JSON 正文写 code=401。签名有效仍不等于有权访问任意记录：资源所属、角色、租户和字段范围继续由业务模型/自动表单条件控制。登录、注册、刷新等公开入口不要放进要求现成 access token 的同一拦截范围。

## 分配到应用和路径

把实际用到的策略合并进已有 config/middleware.php：

```php
<?php
return [
    'middleware' => [
        '' => [],
        'api' => [
            \support\middleware\Cors::class,
            \support\middleware\ApiAuth::class,
        ],
        'path:/downloads' => [\support\middleware\ApiAuth::class],
    ],
    'static_middleware' => [],
];
```

这里的 Cors 类见下文；不用跨域就移除它，不随意替换项目既有策略。'' 是全局，api 是应用名，path:/downloads 是 URL 路径及其子路径，不是磁盘目录，也不匹配 /downloads-other。多个匹配路径按配置顺序执行，不是只选最长前缀。

配置只引用真实可加载、有公开 handle(request, next) 的类。错误类名或配置启动时明确拒绝，不悄悄跳过鉴权。类通常零参数构造，中间件通过容器复用；只读配置可以作已声明属性，当前用户/请求/响应不能保存在对象或静态属性里。

## CORS：明确来源，不绕过鉴权

support/middleware/Cors.php。示例仅允许指定控制台来源、GET/POST 和两个请求头，不携带 Cookie；按实际 API 范围调整，不使用无条件 *：

```php
<?php
namespace support\middleware;

/** 示例 API 跨域策略；CORS 只约束浏览器跨域读取，不代替登录权限。 */
class Cors
{
    private array $origins = ['https://console.example.com'];
    private array $methods = ['GET', 'POST'];
    private array $headers = ['authorization', 'content-type'];

    /** 预检先验证允许项；真实请求仍交给后续 ApiAuth 与业务。 */
    public function handle($request, callable $next)
    {
        $origin = $request->header('origin', '');
        if ($origin === '') {
            return $next($request);
        }
        if (!in_array($origin, $this->origins, true)) {
            return $request->json(['error' => 'origin_not_allowed'])->withStatus(403);
        }
        $method = $request->header('access-control-request-method', '');
        if ($request->method() === 'OPTIONS' && $method !== '') {
            $headers = strtolower($request->header('access-control-request-headers', ''));
            $requested = $headers === '' ? [] : array_map('trim', explode(',', $headers));
            if (!in_array($method, $this->methods, true) || array_diff($requested, $this->headers)) {
                return $request->json(['error' => 'preflight_not_allowed'])->withStatus(403);
            }
            $response = $request->response('', 204);
        } else {
            $nextResponse = $next($request);
            $response = $nextResponse instanceof \Workerman\Protocols\Http\Response
                ? \RC\Http\Workerman\Response::fromNative($nextResponse, $request)
                : $request->response($nextResponse);
        }
        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type')
            ->withHeaders(['Vary' => 'Origin']);
    }
}
```

原生响应转为 RC 响应时保留状态、正文、Cookie/文件，而不是把完整 HTTP 报文当正文。Vary 与已有字段合并，不覆盖 Accept-Encoding 等缓存条件。

CORS 放在应用 ApiAuth 前，才能给合法预检和鉴权失败响应添加对应头；已匹配资源的 405 也可被应用/全局中间件包围。不存在资源、提前被拒绝的应用等不保证进入本链。不要靠“所有 OPTIONS 都直接 204”绕过来源/方法检查。

Bearer Authorization 需要允许相应头；本例不发送 Access-Control-Allow-Credentials。确需跨站 Cookie 时另按业务设置凭据、精确 Origin 和 CSRF 保护，不能与 * 混用。非浏览器客户端不受 CORS 约束，仍必须鉴权。协议见 [Fetch CORS 规范](https://fetch.spec.whatwg.org/#http-cors-protocol)。

## 执行顺序

| 请求入口 | 请求进入顺序 |
| --- | --- |
| 自定义控制器路由 | 全局 → 应用 → 路径 → 外层/内层分组 → 当前路由 → 业务 |
| 普通 MVC/Query/fallback | 全局 → 应用 → 路径 → 业务 |
| 普通公开文件 | 全局 → 静态 → 路径 → 文件 |
| 显式静态映射 | 全局 → 应用 → 静态 → 路径 → 分组 → 当前路由 → 文件 |

响应按相反顺序返回。框架缓存回调链，不缓存授权结果，每次请求仍重新执行策略。重复在应用、路径和单条路由上配置同一个鉴权类，会按这些声明执行，不是自动去重。

静态中间件只保护框架分发；Nginx/Apache 直接返回的文件不经过它。仅保护别名不会保护原始公开 URL。浏览器 img/a 等请求也不会自动附带 Bearer 头，不能把全站静态 JWT 拦截直接套到公开后台前端。

## 请求内共享与下一步

ApiAuth 成功后通过 $request->auth 传递本次 claims，控制器使用相同请求读取；不是跨请求身份缓存。其他输入用框架验证器，校验完成的数据再交给 AF/SDB，不自行初始化数据库或 Token 引擎。

$next(request) 只调用一次，表示继续；提前返回响应会中止后续业务。模板 assign 不是请求上下文，渲染前暂存值的清理见[视图](md/view.md)。

需要单条/分组策略时使用[路由 middleware()](md/route.md)。保留旧 ['handle' => 'Auth'] 相对类写法，可定位 support/middleware/Auth.php；不允许绝对路径、.. 或任意 includes。更改策略后重载/重启，不在请求中热改注册表。
