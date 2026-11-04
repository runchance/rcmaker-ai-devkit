# 响应对象

控制器返回字符串或框架响应对象，框架负责发送。不要自己 echo、header、readfile，或把完整 HTTP 报文拼进正文；JSON 使用现成 `$req->json()`。

## JSON 与状态码

```php
return $req->json(['saved' => true])
    ->withStatus(201)
    ->withHeader('X-App', 'rcmaker');
```

自动设置 Content-Type: application/json。编码失败沿用框架错误 JSON 结构，不返回空正文；业务不要把错误结构当作成功数据。方法会修改并返回同一个响应对象，并非 PSR-7 不可变对象。

## 文本与 XML

```php
return $req->response('Hello World', 200, [
    'Content-Type' => 'text/plain; charset=UTF-8',
    'X-App' => 'rcmaker',
]);
```

```php
return $req->xml('<?xml version="1.0" encoding="UTF-8"?><result><ok>1</ok></result>');
```

XML 使用 text/xml；拼接用户数据时仍须正确 XML 编码，返回 XML 不表示已安全过滤。模板渲染见[视图](md/view.md)，不为返回 JSON 手写编码器。

## JSONP 兼容入口

新接口优先返回 JSON，按项目需要配置跨域策略；JSONP 仅用于已有调用方，不返回敏感登录或用户数据。

```php
return $req->jsonp(['code' => 0, 'message' => 'ok'], 'app.callback');
```

callback 仅接受 ASCII 标识符形状及点号链，例如 callback、app.callback；非法名称回退为 callback，前端仍须预先定义函数。所有数据，包括字符串、布尔值和 null，都按 **PHP 值**经过一次 JSON 编码，不作为 JavaScript 源码拼接。

**升级注意：**旧版字符串会原样插入 JavaScript，存在注入风险且 false/null 结果错误；现在字符串成为 JSON 字符串。原来传预编码 JSON 的调用，应改为传 PHP 数组/对象，不再把 JSON 文本当代码。响应明确使用 application/javascript; charset=utf-8 和 nosniff；普通 json() 行为不变。

## 重定向

```php
return $req->redirect('/index', 302, ['X-Redirect-From' => 'login']);
```

可按需求选 301/302/303/307/308。这里只清理 Header 换行，不提供 URL 授权；用户输入的跳转地址仍须限定站内路径或可信域名。

## 修改 Header 和正文

```php
$response = $req->response('ready');
$response->withStatus(202)->withHeader('Content-Type', 'text/plain; charset=UTF-8');
$response->withHeaders(['X-Trace' => 'trace-42', 'X-Temporary' => 'remove-me']);
$response->withoutHeader('X-Temporary');
$response->withBody('accepted');
return $response;
```

header/withHeader/getHeader/withoutHeader 按名称大小写匹配；withHeaders 合并可重复字段，Content-Type、Location 等单值字段替换为有效值。Set-Cookie 保留多条，不能自行用逗号合并。字段名、控制字节和无效状态会明确报错，不静默输出坏报文。

`getHeaders()`、`getStatusCode()`、`getReasonPhrase()`、`rawBody()` 可检查对象数据；rawBody 不是带状态行和头部的完整 HTTP 字节。HTTP/1.x 版本可用 withProtocolVersion('1.0' 或 '1.1')，不伪造 HTTP/2 状态行。Cookie 用法见[Cookie](md/cookie.md)。

## 文件与条件请求

以下示例假定 public/guide.txt 已存在：

```php
return $req->response()->file(public_path() . '/guide.txt');
```

内置资源遵守 public_path()，二进制中可从 PHAR 读取；外部导出、上传则用 phar_path() 下的 data。file() 设置 Last-Modified，合法条件 GET/HEAD 可返回 304；If-None-Match 优先于日期，有 ETag 时可作相应比较，不自动为所有文件计算 ETag。请求 Range 不代表已实现完整多范围/If-Range 支持。

## 下载

示例假定业务已经生成文件并完成权限检查：

```php
return $req->download(phar_path() . '/data/exports/report.txt', 'report.txt');
```

`$req->D()` 是同一下载入口，也可用 `$req->response()->download()`。下载名清理目录及危险头部字符，但文件路径仍由服务端固定或映射，不能直接拼用户提交的任意路径。大文件流式输出时文件应保持稳定，不能边下载边覆盖。

## 发送边界

标准响应在内部直接使用同一个发送器，业务无需调整返回值写法。自定义响应子类覆写的 `send()` 仍会执行；这项优化不会绕过 Session 提交、HEAD 正文抑制、Cookie 合并和最终连接关闭检查。

底层响应扩展仍可覆写三参数 `bad($request, $status = 404, $e = '404 Not Found')`，无需为头部数组修改旧签名。第四个位置参数头部数组仍兼容；需要命名头部参数时使用 `badWithHeaders(..., headers: [...])`，不要给旧 `bad()` 传 `headers:`。普通业务仍返回框架响应，由框架统一发送。

设置 Cookie 使用框架助手，多次调用会保留多条 Set-Cookie：

```php
$req->SC(['locale' => 'zh-CN']);
return $req->json(['saved' => true]);
```

已有扩展在 Session 提交回调里使用 `SC()` / `setcookies()` 也会在本次发送前合入。提交或 Cookie 校验失败时清空待发助手队列，避免带入错误响应；普通业务不需要接管或重复提交 Session。已经发送的 Cookie 无法撤回。

HEAD 不发送正文，保留对应表示长度；204/304 等无正文状态不会泄露业务正文。withFile(file, offset, length) 可指定受支持的文件切片，不等于自动解析客户端 Range 请求。不存在的文件返回 404。

Workerman 走原生协议编码，FPM 使用真实状态、Header、正文/文件输出。Session 在输出前提交，失败不能继续发送成功响应。网络已断或输出已开始后的失败无法回滚；不要在异步回调中长期保留可复用的 RC 请求/响应对象。

最终响应头包含 `Connection: close` 时，Workerman 会在发送完成后实际关闭连接；Session 提交钩子在发送前追加的头部也适用。close 优先于 keep-alive，HEAD 仍只发头部。普通业务使用 `->withHeader('Connection', 'close')` 即可，不需要接管 Session 提交或自行关闭底层连接。
