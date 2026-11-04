# 本地验证码

提供两种可切换的本地组件，不依赖第三方账号、云服务或 CDN：

| 提供方 | 使用场景 | 存储 |
| --- | --- | --- |
| `image` | 输入图片中的字符，保留旧 `C()` / `CC()` 用法 | Session、框架缓存或自定义闭包 |
| `slider` | 离线拼图滑块，服务端验证后签发一次性业务凭证 | 框架缓存 |

验证码不是登录鉴权，也不能保证抵抗图像识别或 AI；仍需配合请求限流、账户权限和异常监控。图片为默认提供方，旧配置不写 `provider` 仍可使用。

## 配置

保留框架引导：图片 Session 模式需要 `RC\Session`，缓存/滑块模式需要 `RC\Helper\Cache\Raw`，业务代码不重新启动组件。`config/captcha.php` 可同时配置两条连接：

```php
<?php
return [
    'default' => [
        'provider' => 'image',
        'store' => 'session',
        'expire' => 300,
        'length' => 5,
        'autoDelete' => true,
        'return' => 'image',
        'image_type' => 'jpeg',
        'phrase' => ['width' => 150, 'height' => 40, 'font' => null, 'fingerprint' => null],
    ],
    'slider' => [
        'provider' => 'slider',
        'expire' => 120,
        'token_expire' => 60,
        'width' => 280,
        'height' => 160,
        'tolerance' => 3,
        'rate_limit' => ['window' => 60, 'max_requests' => 30],
        // 生产建议使用自有背景图片：
        // 'backgrounds' => [public_path() . '/captcha/background.jpg'],
    ],
];
```

不要把图片连接的 `store=session` 等字段原样复制给滑块。滑块只用框架缓存，不能关闭限流、以原生 Session 存储或让前端直接放行。

## 图片验证码

控制器放在 `apps/index/controller/captcha.php`，保留其他项目代码：

```php
<?php
namespace app\index\controller;

/** 本地验证码接口；可按业务选择图片或滑块连接。 */
class captcha
{
    /** GET：返回不可缓存的图片；浏览器须在后续请求带回同一 Session Cookie。 */
    public function image($req)
    {
        return $req->captcha('login');
    }

    /** POST：校验当前图片答案；通过后仍需执行账户鉴权。 */
    public function check($req)
    {
        if (!$req->captchaCheck('login', $req->post('captcha'))) {
            return $req->json(['error' => 'invalid_captcha'])->withStatus(400);
        }
        return $req->json(['verified' => true]);
    }

    /** GET：生成独立的离线滑块挑战。 */
    public function slider($req)
    {
        return $req->captcha('login', 'slider');
    }

    /** POST：验证一次拖拽，成功返回业务端要消费的 token。 */
    public function verify($req)
    {
        return $req->json($req->captchaVerify('login', $req->post(), 'slider'));
    }

    /** GET：只提供内置 widget.js / widget.css，不读取任意文件。 */
    public function asset($req)
    {
        return $req->captchaAsset($req->get('file', ''));
    }
}
```

现有路由配置中增加：

```php
use RC\Route;
use app\index\controller\captcha;

Route::get('/captcha/image', [captcha::class, 'image']);
Route::post('/captcha/check', [captcha::class, 'check']);
Route::get('/captcha/slider', [captcha::class, 'slider']);
Route::post('/captcha/verify', [captcha::class, 'verify']);
Route::get('/captcha/assets', [captcha::class, 'asset']);
```

普通图片可直接用 `<img src="/captcha/image">`，将输入字段 `captcha` POST 到校验接口。`C()` 等同 `captcha()`，`CC()` 等同 `captchaCheck()`。

**默认在一次格式有效的尝试时消费图片验证码，不论答案对错；输错应刷新图片。** `autoDelete=false` 才允许有效期内反复校验，不建议登录使用；旧拼写 `autoDelte` 保留兼容。空答案、数组等无效类型返回 false，不当作成功。

## 滑块前端

前端可放在绑定独立进程组的静态应用中，并按静态应用规则预加载。下列同源路径由后端 APP 提供，静态进程不承担验证：

```html
<link rel="stylesheet" href="/captcha/assets?file=widget.css">
<form method="post" action="/login">
    <div id="captcha"></div>
    <button type="submit">登录</button>
</form>
<script src="/captcha/assets?file=widget.js"></script>
<script>
const captcha = new RcmakerCaptcha('#captcha', {
    challengeUrl: '/captcha/slider',
    verifyUrl: '/captcha/verify',
    inputName: 'captcha',
    theme: 'auto'
});
</script>
```

改用图片时将 `challengeUrl` 指向 `/captcha/image`，组件会根据响应自动选择图片输入或滑块。图片 Session 模式必须带回 Cookie；跨域时显式配置 CORS 和 credentials，不使用任意来源通配授权。SPA 移除组件时调用 `destroy()`，需要换题时调用 `reset()`；JSON 业务请求用 `getValue()` 取值。

## 业务端必须消费凭证

滑块流程为“获取挑战 → 服务端验证拖拽 → 获得 token → 业务提交时消费 token”。真实登录动作开头还须执行：

```php
if (!$req->captchaCheck('login', $req->post('captcha'), 'slider')) {
    return $req->json(['error' => 'invalid_captcha'])->withStatus(400);
}
// 通过后再校验账户，最后使用框架 Token/JWT 签发登录令牌。
```

挑战 ID、前端成功标记或布尔值不能代替 token。拖拽失败后挑战失效，最终 token 也只能用一次；不要将“验证码通过”放入长期缓存给后续请求放行。生成、拖拽和业务消费须使用同一后端应用、连接名和用途名。

## 存储、隔离与有效期

| 设置 | 实际行为 |
| --- | --- |
| 图片 `store=session` | 使用当前请求 Session；验证码另有有效期，不等于 Session 寿命 |
| 图片 `store=cache` | 使用框架缓存；同一连接、名称和 IP 重发会覆盖旧码；不自动按浏览器或应用隔离 |
| 图片 `store=closure` | 写入闭包 `($key, $phrase, $expire)`，返回 false 表示失败；校验需传入同一存储的 get/pull 对象，并自行保证 TTL |
| 图片 `return=text` | 仅内部可信流程使用；**不能把答案作为公开验证码接口返回** |
| 滑块绑定 | 应用、连接、用途、IP、User-Agent；挑战和最终 token 独立过期 |
| 滑块期限 | 挑战 30–600 秒，token 30–300 秒；各阶段均有请求限流 |

图片键不再是答案参与的旧 MD5 拼接。缓存模式下同一 NAT 的用户可能共享 IP，须使用不可猜测且按流程核对的独立挑战名，或选择 Session；不要依赖旧键格式，也不要让攻击者任意指定其他用户的挑战名。升级后旧验证码失效，刷新即可，不清空整个共享缓存。

滑块默认使用实际连接 `remoteIp()`，不直接信任转发头。反向代理会共享代理 IP 配额，只有明确限定可信入口后才能配置 `client_ip`；不能无条件采用客户端提交的 X-Real-IP。图片沿用框架 `ip()`，请核对[可信代理配置](md/request.md)。

## PHP 扩展与单文件部署

- 图片需要 GD、FreeType 和选定格式支持；默认 JPEG 不是“有 gd 扩展就一定可用”。
- 滑块默认素材需要 GD JPEG/PNG，可换自有 PNG 背景；无需 Imagick。背景只能是可读本地/PHAR 文件，不接受远程 URL。
- 原版引擎、字体、JS/CSS 和素材可从 PHAR 读取，资源路径遵循 `public_path()`；不要要求用户把 public 再复制到 exe 旁。
- 字体按需释放到外部运行目录，业务缓存也放外部。Linux 多机使用共享 Redis；Windows 开发可以使用 File。
- 加密构建保留经过精确校验的公开滑块核心原文，RC 与业务 PHP 仍加密；不要自行删除核心哈希检查。
- 本地滑块不是云端风控，生产使用足量自有背景；只依赖指针拖拽不满足所有无障碍需求，应准备合适的替代验证方式。

底层分别复用原版 [Gregwar Captcha](https://github.com/Gregwar/Captcha) 与 [zxf/captcha](https://github.com/zhaoxianfang/captcha)。桌面鼠标、窄屏触控模拟已通过 Linux 后端的完整验证与一次性消费流程；触控模拟不等于真机，仍需结合业务验收浏览器兼容性和无障碍替代方案，不把示例当成所有环境的验证结论。


