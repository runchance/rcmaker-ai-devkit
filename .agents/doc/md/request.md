# 请求对象

控制器动作的第一个参数 `$req` 由框架传入，用于读取输入、文件和请求上下文。对象属于本次请求，业务不自己构造，也不放进全局、静态属性或延迟任务中长期保存。

## 第一个接口

例如 `apps/index/controller/test.php` 的动作代码体：

```php
$name = validator()->check($req->get('name', 'World'), [
    'rule' => 'string', 'len' => [1, 64], 'options' => ['filter' => 'trim'],
]);
return $req->json(['hello' => $name]);
```

GET 参数不等于已验证数据。自动表单写入用 AF；普通输入使用框架验证器，再交给 SDB 或业务模型。

## 参数与请求体

| 方法 | 返回内容 |
| --- | --- |
| get() / get(key, default) | Query 参数数组 / 一个值 |
| post() / post(key, default) | 已解析正文参数 / 一个值 |
| rawBody() | 原始请求体字节 |
| header() / header(name, default) | 请求头数组 / 单个头 |
| cookie() / cookie(name, default) | 浏览器提交的 Cookie |
| file() / file(field) | 上传树 / 指定字段，缺失为 [] / null |

表单和可识别的 JSON 正文可从 post 取值；JSON 解析并不自动验证结构或字段。签名校验等需要原始字节时使用 rawBody，不把重新编码后的 JSON 当作原文。

```php
$data = validator()->input($req->post(), [
    'id' => ['rule' => 'pint', 'range' => [1, PHP_INT_MAX]],
    'email' => ['rule' => 'email', 'options' => ['filter' => 'trim']],
]);
return $req->json($data);
```

读取单个 Header 建议使用小写名称，跨模式保持一致；header() 只表示 HTTP 请求头，不包含服务器环境变量。

## 请求信息与客户端 IP

```php
return $req->json([
    'method' => $req->method(),
    'path' => $req->path(),
    'host' => $req->host(),
    'hostname' => $req->host(true),
    'query' => $req->queryString(),
    'ip' => $req->ip(),
    'remote_ip' => $req->remoteIp(),
    'accept_json' => $req->acceptJson(),
    'ajax' => $req->isAjax(),
]);
```

`ip()` **默认只取连接地址**，不信任任意 x-forwarded-for / x-real-ip。只有在已有 APP/进程配置中明确指定 trusted_proxies 和 trusted_proxy_header，才解析来自可信代理的指定头；`remoteIp()` 始终表示直接对端。独立 APP 可覆盖代理策略，不要在请求里动态重配。

Host 和代理头均可能来自客户端，不自行用它们判断管理员、租户权限或生成任意外部请求目的地。`acceptJson()` 是 Accept 中含 json 的简便判断，不是完整带权重的内容协商；`expectsJson()` 还考虑 Ajax/Pjax，不自动设置响应格式。

## 上传：先校验，再存到外部数据目录

```php
$file = validator()->check($req->file('avatar'), [
    'rule' => 'file',
    'options' => ['size' => 2 * 1024 * 1024, 'ext' => ['png'], 'mime' => ['image/png'], 'image' => [null, null, 'png']],
]);
$directory = phar_path() . '/data/uploads';
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    throw new \RuntimeException('Cannot create upload directory.');
}
$name = bin2hex(random_bytes(16)) . '.png';
$file->move($directory . '/' . $name);
return $req->json(['file' => $name])->withStatus(201);
```

不能按 getUploadName() 拼接保存路径，也不把可变上传写进可能只读的 PHAR public。客户端扩展名不可信，mime 检查实际内容，image 只是图片元数据检查，不是完整安全扫描。业务继续限制访问权限、配额及存储目录执行权限。

多文件保留字段和下标结构，不能假定一个字段永远只有单个对象；校验方式见[验证器与上传](md/module/validation.md)。Workerman 请求大小受所属主/独立 APP 的 max_package_size 限制，FPM 另受 upload_max_filesize / post_max_size 限制。当前请求内完成保存，不在异步任务里持有临时上传对象。

## 路由信息与自定义上下文

`$req->app` 含框架已经解析的 app/controller/action/class 等信息，不能把它当成请求参数或由业务随意改写路由结果。中间件可使用请求属性传递本次上下文：

```php
$req->requestTrace = 'trace-42';
return $req->json(['trace' => $req->requestTrace]);
```

属性在下一次请求绑定时清理。不要依赖连接 ID、同一个 PHP 对象或长连接保存用户状态；跨请求数据用框架 Session/缓存及明确的业务键。延迟回调只捕获必要的标量/业务 ID，不捕获可复用的请求对象。

## 原生接口

Workerman 下，框架会复用标准请求已经解析的方法、头部和路由键。缓存只包含原始 HTTP 请求的定位信息，不保存用户身份、Session、控制器结果或进程绑定；认证、中间件和业务逻辑仍逐次执行。业务继续使用 `$req->method()`、`header()`、`path()` 等公开接口，不直接读取或改写内部解析字段。

自定义请求子类的公开方法仍会正常调用，不因这项优化被标准请求的缓存替代。长连接也不代表请求对象可以跨请求保存用户状态。

Workerman 中确需读取底层能力时：

```php
$uri = $req->raw('uri');
return $req->json(['uri' => $uri]);
```

raw 只调用真实存在的方法或读取底层数组属性；不是所有运行模式都有相同的 server 属性，FPM 返回 null。名称必须由可信代码固定，不能从用户输入选择方法；普通业务优先用上面的统一入口。

## 助手函数映射

需要请求上下文的框架 helper，可省去显式的第一个请求参数：

| 能力 | 全局入口 | 请求映射 |
| --- | --- | --- |
| 普通/JSON/XML/JSONP/重定向 | response(req, ...)、json、xml、jsonp、redirect | response/R、json、xml、jsonp、redirect |
| 自动表单 / 普通数据库 | autoForm(req, ...)、simple_database(req, ...) | AF/autoForm、SDB/simple_database |
| Session / Cookie | sessions(req, ...)、setcookies、getcookies | S/sessions、SC/setcookies、GC/getcookies |
| JWT / 短信 | token(req, ...)、sms(req, ...) | T/token、sms |
| 验证码生成/校验 | captcha(req, ...)、captchaCheck、captchaVerify、captchaAsset | C/captcha、CC/captchaCheck、captchaVerify、captchaAsset |
| 文件下载 / 视图 | download(req, ...)、view(req, ...) | D/download、V/view |
| PDF / 二维码 / 模型 | pdf(req, ...)、qrcode、model | P/pdf、Q/qrcode、M/model |

表中 req 表示实际 `$req`；简写只是同一框架能力，不是新的全局状态。无需请求的 validator()、cache()、curl() 等仍使用各自正常入口。响应、Cookie、Session 分别见[响应](md/response.md)、[Cookie](md/cookie.md)、[Session](md/session.md)。
