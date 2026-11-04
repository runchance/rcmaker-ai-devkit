# Cookie 管理

Cookie 由响应中的 Set-Cookie 交给浏览器保存，下次请求再由浏览器提交。设置 Cookie 不会立刻修改本次请求的 `$req->cookie()`；客户端也可以伪造 Cookie，不能直接把值当作登录身份。

## 推荐：在响应对象上设置

以下代码放在控制器动作中：

```php
$response = $req->json(['saved' => true]);
$response->cookie('theme', 'dark', 3600, '/', '', false, true, 'Lax');
$response->cookie('region', 'local', null, '/', '', false, true, 'Lax');
return $response;
```

`cookie(name, value, maxAge, path, domain, secure, httpOnly, sameSite)` 使用相对秒数，Workerman 与框架 FPM 响应入口保持一致：

| maxAge | 含义 |
| --- | --- |
| null（省略时默认） | 浏览器会话 Cookie，不附到期时间 |
| 正整数，例如 3600 | 从现在起保存对应秒数 |
| 0 或负整数 | 立即过期，用于删除 |

不要把 `time() + 3600` 传作响应对象的 maxAge。示例适合本机 HTTP，HTTPS 部署应启用 secure；SameSite=None 还须符合浏览器的 HTTPS 要求。HttpOnly 不能代替 CSRF 防护或服务端权限判断。

## 删除

用相同名称、Path 和 Domain 写回过期 Cookie：

```php
$response = $req->json(['deleted' => true]);
$response->cookie('theme', '', -1, '/', '', false, true, 'Lax');
return $response;
```

设置时使用其他 Path/Domain，删除时也必须一致；客户端最终是否保存/删除仍受浏览器策略影响，服务端没有“强制删除成功”的回执。

## 旧助手函数兼容

保留 `setcookies($req, ...)` / `SC($req, ...)`，请求映射为 `$req->SC(...)`。这个旧入口没有 SameSite 参数，**expires 仍有历史运行模式差异**，新代码优先用上面的响应对象。

```php
$req->SC(['legacy' => 'on'], 3600, '/', '', false, true);
return $req->json(['queued' => true]);
```

这段只展示 Workerman 下的旧写法；普通 FPM 应传绝对到期时间，不能原样跨模式复制：

| 旧 helper 的 expires | Workerman | FPM |
| --- | --- | --- |
| 0 / 省略 | 会话 Cookie | 会话 Cookie |
| 正整数 | 相对秒数 | Unix 时间戳 |
| 删除 | 负数，例如 -1 | 过去的时间戳 |

未把旧签名悄悄改成另一种语义。跨运行模式、需要 SameSite 或希望统一过期规则时，直接使用响应对象的 `cookie()`。PHP 原生时间戳语义见 [setcookie 手册](https://www.php.net/manual/en/function.setcookie.php)。

## 读取

```php
return $req->json([
    'theme' => $req->cookie('theme', 'light'),
    'region' => $req->GC('region', 'unknown'),
    'all' => $req->cookie(),
]);
```

`getcookies($req, key, default)` / `GC($req, ...)` 是同一请求读取入口，不是读取服务端刚排队的响应 Cookie。Cookie 值是客户端输入；业务使用前仍通过框架验证器检查，不直接拼 SQL、文件路径或 HTML。

多条业务 Cookie 与 Session Cookie 会保留为多条 Set-Cookie。不要把多条 Cookie 用逗号手工合并，也不在常驻进程的静态变量里保存某个用户的 Cookie。
