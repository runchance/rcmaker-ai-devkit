# Session 管理

Session 用于浏览器会话数据。框架负责初始化和响应前保存，业务使用 `$req->session()`，不要调用原生 `session_start()` 或自行初始化处理器。新接口默认鉴权仍优先使用 [JWT Token](md/module/token.md)。

## 默认文件配置

`config/session.php`，开发环境不依赖 Redis：

```php
<?php
return [
    'handler' => \RC\Http\FileSessionHandler::class,
    'session_name' => 'PHPSID',
    'lifetime' => 1440,
    'cookie_lifetime' => 0,
    'cookie_path' => '/',
    'domain' => '',
    'secure' => false,
    'http_only' => true,
    'same_site' => 'Lax',
    'use_strict_mode' => true,
    'auto_update_timestamp' => false,
    'max_data_size' => 1048576,
    'gc_probability' => [1, 1000],
    'config' => [
        'file' => ['save_path' => runtime_path() . '/sessions'],
    ],
];
```

HTTPS 部署应把 secure 设为 true；本机 HTTP 不要直接照搬 HTTPS Cookie 设置。`lifetime` 是服务端存储有效秒数，`cookie_lifetime` 是浏览器 Cookie 相对秒数，0 表示会话 Cookie，**不是时间戳**。浏览器关闭和服务端数据过期是两回事。

| 配置 | 用途 |
| --- | --- |
| session_name / cookie_path / domain | 决定浏览器发送哪个 Cookie，不等于用户权限 |
| http_only / same_site / secure | 限制脚本读取及跨站/HTTPS 发送；None 必须配 secure |
| use_strict_mode | 格式合法但未保存过的客户端 SID 也会换成新 SID |
| auto_update_timestamp | true 时续期已有存储，不自动滚动 Cookie 到期时间 |
| max_data_size | 序列化字节上限；这里为 1 MiB |
| gc_probability | 文件清理抽样；Redis 主要依靠 TTL |

## 写入与读取

以下片段放在控制器动作中，`$req` 由框架传入：

```php
$data = validator()->input($req->post(), [
    'name' => ['rule' => 'string', 'len' => [1, 32], 'options' => ['filter' => 'trim']],
]);
$session = $req->session();
$session->put($data);
return $req->json(['saved' => true]);
```

同一请求重复调用取得当前对象。之后的新请求只有携带同一 SID Cookie、指向同一存储，才能读取之前的数据：

```php
$session = $req->session();
return $req->json([
    'name' => $session->get('name', 'guest'),
    'all' => $session->all(),
]);
```

## 常用操作

| 方法 | 含义 |
| --- | --- |
| set(key, value) / put(array) | 设置一个值 / 批量合并 |
| get(key, default) / all() | 读取值 / 全部数据 |
| delete(key) / forget(key 或数组) | 删除一个或多个键 |
| pull(key, default) | 读取后删除 |
| flush() | 清空本次会话数据，不是全站所有会话 |
| has(key) / exists(key) | has 对 null 为 false，exists 对已保存的 null 为 true |

快捷入口是 `sessions($req, ...)` / `S($req, ...)`，不是全局 `session()`：

```php
$req->S(['theme' => 'dark']);
$theme = $req->S('theme', 'light');
$all = $req->S();
return $req->json(['theme' => $theme, 'all' => $all]);
```

第一个参数为数组表示写入，为字符串表示读取，为 null 表示全部数据。第二参数只作读取默认值。写入快捷入口返回 null，不是新的 Session 对象。

## 登录后更换 ID

身份认证成功或权限提升后，换 ID 并删除旧会话；下面只展示轮换，不替代认证：

```php
$newId = $req->sessionRegenerateId(true);
$req->session()->set('auth_level', 'verified');
return $req->json(['rotated' => true]);
```

轮换后重新通过 `$req->session()` 取对象，不继续修改轮换前保存的旧引用。不要在响应中返回 SID，也不手工拼接 Session Cookie。

## Redis 与多应用

需要共享存储时，把 handler 改为 `RC\Http\RedisSessionHandler::class`，并在 config 下配置 redis 段；例如：

```php
$redisStorage = [
    'host' => rcEnv('redis.host', '127.0.0.1'),
    'port' => rcEnv('redis.port', 6379),
    'auth' => rcEnv('redis.password', ''),
    'timeout' => 2,
    'read_timeout' => 2,
    'database' => 0,
    'prefix' => 'my-product:session:',
];
```

上面只是配置段，保存为 `config['redis']`，保留顶层生命周期选项。Cluster 用 `RC\Http\RedisClusterSessionHandler::class` 和 `redis_cluster` 段，host 为节点数组、数据库为 0；实际部署再配置 ACL/TLS 等选项。不要在业务请求中切换全局后端、调用 start 或手工连 Redis。

`bind_process` 不自动隔离 Session；不同应用要根据需要规划 Cookie 名称、Domain/Path 和存储前缀/目录。多个 Linux Worker 使用同一服务端存储才共享会话；这不是 PHP 对象共享。

## 保存与并发边界

未使用 Session 的请求不创建会话存储。框架在输出前提交，成功后才发布新 SID Cookie；保存失败应进入异常处理，不能捕获后继续返回登录成功，也不能无条件重试可能已写入的操作。

只保存标量、null 和数组，不放对象、资源、循环引用或整个请求。默认最多 64 层、65536 个遍历节点；损坏或超限旧数据会报错，不悄悄当空会话。

文件操作的锁与原子发布**不是整次请求的读改写事务**。同 SID 并发请求仍可能覆盖彼此修改，不用 Session 做余额、库存或原子计数。runtime 下会话属于可清理运行状态，清理会让用户重新登录；客户数据库和持久文件仍放外部 data，不能一同清除。
