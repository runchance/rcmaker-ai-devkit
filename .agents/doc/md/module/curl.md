# HTTP 请求与下载

使用 `curl()` 调外部接口，`curl(true)` 批量并发请求。框架集成原版 [PHP-Curl-Class](https://github.com/php-curl-class/php-curl-class)，RC 适配层负责请求状态、下载文件和资源释放；不是另写一套 HTTP 引擎。

两个入口都是全局 helper，不是 Request 映射方法。每次调用返回新对象；同一个任务可以保留对象串行复用，但请求头、鉴权和 Cookie 会保留，直到修改或 `reset()`。

## 单请求

以下是控制器动作中的代码，`$req` 由框架传入，`$upstreamUrl` 来自可信的服务端配置。不要直接采用客户提交的任意 URL。

```php
$client = curl();
try {
    $client->setTimeout(10);
    $client->setHeader('Accept', 'application/json');
    $client->get($upstreamUrl, ['page' => 1]);
    if ($client->error) {
        // 服务端按需记录 errorCode/errorMessage，不向客户暴露上游原始响应。
        return $req->json(['error' => 'upstream_unavailable'])->withStatus(502);
    }
    return $req->json(['data' => $client->response]);
} finally {
    $client->close();
}
```

| 属性 | 含义 |
| --- | --- |
| `response` / `rawResponse` | 自动解码后的内容 / 原始响应体 |
| `httpStatusCode` | 实际 HTTP 状态码 |
| `error` / `errorCode` / `errorMessage` | 是否失败及诊断信息 |
| `responseHeaders` / `responseCookies` | 响应头 / Cookie 容器，后者不是原生数组 |

HTTP 成功不等于业务成功，还需按上游协议检查业务字段。`get()`、`post()`、`put()`、`patch()`、`delete()`、`head()`、`options()` 均可使用；具体参数查固定依赖版本的上游说明。

## 发送 JSON

```php
$client = curl();
try {
    $client->setTimeout(10);
    $client->setHeader('Content-Type', 'application/json');
    $client->post($upstreamUrl, ['name' => 'Tom', 'age' => 18]);
    if ($client->error) {
        return $req->json(['error' => 'upstream_unavailable'])->withStatus(502);
    }
    return $req->json(['data' => $client->response]);
} finally {
    $client->close();
}
```

JSON 请求头下，数组由上游编码。需要原始字节时读 `rawResponse`；`setJsonDecoder(false)` 可关闭 JSON 解码。不要把服务端密钥写死在控制器或错误响应中。

## 并发请求

`$urls` 是服务端确认过的地址列表；结果用请求 ID 区分，不依赖完成顺序：

```php
$multi = curl(true);
$results = [];
try {
    $multi->setTimeout(10);
    $multi->setConcurrency(5);
    $multi->success(static function ($client) use (&$results): void {
        $results[$client->id] = ['ok' => true, 'data' => $client->response];
    });
    $multi->error(static function ($client) use (&$results): void {
        $results[$client->id] = ['ok' => false, 'status' => $client->httpStatusCode];
    });
    foreach ($urls as $url) {
        $multi->addGet($url);
    }
    $multi->start();
    return $req->json(['results' => $results]);
} finally {
    $multi->close();
}
```

- `start()` 阻塞调用方直到这批结束，不代表启用 Workerman 协程。
- `addGet()`、`addPost()` 等创建组内请求；`addDownload()` 用于并发下载，`complete()` 可观察完成。
- `setRateLimit('60/1m')` 设置组内速率；`setRetry(2)` 最多额外重试两次。写入、支付等有副作用的接口不要未经幂等设计就开启重试。
- `stop()` 取消调用时未完成的任务；此后新加的任务由下一次 `start()` 执行。取消不会补发成功/失败回调。
- 回调抛异常会取消剩余任务，已完成的外部操作不会回滚。`close()` 后创建新管理器，不再复用已关闭的组。

手动 `addCurl($client)` 加入的对象不会自动继承组的全部 `setOpt()` 配置，应显式设置该对象的 CA、代理和 TLS 选项。

## 下载到外部目录

`$downloadUrl` 来自可信配置。持久文件放在外部 `data/`，二进制运行时不要写到 PHAR 内：

```php
$directory = phar_path() . '/data/downloads';
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    throw new \RuntimeException('Cannot create download directory.');
}
$target = $directory . '/report.bin';
$client = curl();
try {
    $client->setTimeout(60);
    if (!$client->download($downloadUrl, $target) || $client->error) {
        throw new \RuntimeException('Download failed.');
    }
} finally {
    $client->close();
}
```

先写目标旁的 `.pccdownload`，成功后才重命名发布；失败不预删旧目标。父目录由应用控制，同一目标不允许并发写。

| 已有文件 | 续传规则 |
| --- | --- |
| 只有旧 `.pccdownload` | 不知来源，从零下载，不直接拼接 |
| 有本组件生成的有效 `.pccdownload.meta.json` | 核对文件身份、强 ETag、URL 和范围后续传 |
| 服务器返回完整 200 | 放弃旧片段，从零接收新内容 |
| 206 的身份或范围不匹配 | 不提交目标，明确失败 |

`.pccdownload.lock` 是稳定锁文件，运行时不要删除。元数据不是内容签名；需要认证下载内容时仍要核对可信摘要或签名。`fastDownload($url, $target, 4)` / `_fastDownload()` 支持分段，但要求服务器提供强 ETag 和正确范围，不满足条件会退回普通下载。

## 认证、代理与 TLS

常用设置：`setHeader()`、`setTimeout()`、`setBasicAuthentication()`、`setUserAgent()`、`setCookie()`、`setProxy($host, $port, $username, $password)` 和原生 `setOpt(CURLOPT_..., $value)`。

保持 TLS 对端与主机名校验；证书问题应修 CA 或证书链，不关闭校验。CA、客户端证书/私钥须为 libcurl 可读的真实文件，不能直接传 `phar://`。Windows Schannel 与 Linux OpenSSL 的能力不同，不能只看 PHP 版本推断 TLS/客户端证书支持。

SOCKS 的 `socks5://` 在本机解析目标域名，`socks5h://` 在代理解析。配置用户名密码不一定强制服务端认证；严格 SOCKS 认证依赖 libcurl 版本和认证选项，不把两者混为一谈。

URL 语法正确不等于安全：业务仍需限制目的地、内网地址、DNS 和重定向，避免 SSRF。第三方高级参数见 [PHP-Curl-Class 官方示例](https://github.com/php-curl-class/php-curl-class/tree/master/examples)；框架所用精确版本受 Composer 约束，不跳过版本限制直接升级。



