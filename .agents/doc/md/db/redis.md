# Redis

通用缓存优先使用框架 `cache()`；需要 Redis 数据结构或命令时使用 `redis()` / `RD()`。连接、认证和选库交给框架 bootstrap，业务不重新 connect、auth 或 start。

## 客户端与扩展

| 引擎 | 客户端与用途 |
| --- | --- |
| `raw` | 返回原生 phpredis Redis/RedisCluster，或可选 Composer Predis Client |
| `mix` | 兼容旧 Mix API，提供 RC 管理的命令/事务作用域；仍需要 ext-redis |

raw 可在没有扩展时回落到已安装的稳定 Predis，不会自动下载。两者的返回类型、扫描、事务和管道 API 不完全相同，不能把换客户端理解为所有命令零差异。Mix 不会因为 Workerman 启动就自动启用协程或连接池。

## 配置

`config/bootstrap.php` 保留 `RC\Helper\Redis\Raw`；使用下面的 Mix 事务例子时再加载 `RC\Helper\Redis\Mix`。配置示例 `config/redis.php`：

```php
<?php
return [
    'default_frame' => 'raw',
    'default' => [
        'type' => 'common',
        'host' => rcEnv('redis.host', '127.0.0.1'),
        'port' => rcEnv('redis.port', 6379),
        'username' => rcEnv('redis.username', ''),
        'password' => rcEnv('redis.password', ''),
        'database' => rcEnv('redis.database', 0),
        'timeout' => 5,
        'read_timeout' => 5,
        'persistent' => false,
        'prefix' => 'my-product:data:',
        'client' => 'auto',
    ],
];
```

`client` 可为 auto、phpredis、predis。使用 Mix 时保留 phpredis/auto，不用 Predis。`read_timeout` 优先于旧 readTimeout，普通连接缺省为有限超时；显式 0/-1 在原生 Redis 入口仍表示无限等待，HTTP Worker 不建议使用。缓存与队列有各自更严格的有限超时要求，不混用规则。

ACL 支持 username/password 或密码数组。前缀只应用一次，不要同时拼进业务键，也不修改框架共享原生连接的 setOption、SELECT、认证或序列化器。需要不同设置时配置另一个连接。

## 读写与连接复用

以下是控制器动作中的代码，`$req` 由框架传入：

```php
$redis = RD();
if ($redis->set('guide:message', 'hello') !== true) {
    throw new \RuntimeException('Redis write failed.');
}
return $req->json(['message' => $redis->get('guide:message')]);
```

同一进程、引擎、连接名和固定连接 ID 会复用客户端。不要用随机值、用户 ID 或请求编号作连接 ID，避免不断增加连接。原生客户端是共享运行对象，不要每次请求 close 它；它也不是可跨协程交叠使用的上下文。

配置名和连接 ID 的用法：

```php
$default = redis();
$independent = redis('raw', 'default', 2);
```

## 常用数据结构

方法和返回值由所选客户端决定，下面是 phpredis 常用入口，不是让业务手写连接层：

| 数据 | 常用命令 |
| --- | --- |
| 字符串 / 整数 | set、get、setex、incr、incrBy、decr、append |
| Hash | hSet、hGet、hMSet、hMGet、hGetAll、hDel |
| List | lPush、rPush、lPop、rPop、lRange、lLen |
| Set | sAdd、sRem、sMembers、sIsMember、sInter、sUnion |
| Sorted Set | zAdd、zScore、zRange、zRangeByScore、zRem |
| 键生命周期 | expire、expireAt、ttl、persist、del |
| 分批扫描 | scan；Cluster 须分别处理节点游标 |

`ttl()` 的 -2 表示不存在，-1 表示无到期时间，非负数为剩余秒数。不要在线请求里用 KEYS 扫大库。前缀不是权限或数据库隔离：FLUSHDB/FLUSHALL 不受前缀保护，不能当作清理本项目缓存的普通 API。

## 事务与管道

持续运行的业务可用已有 Mix 作用域，先保证 Mix bootstrap 已启用：

```php
$redis = redis('mix');
$transaction = $redis->multi();
try {
    $transaction->set('guide:counter', 1)->incr('guide:counter');
    $results = $transaction->exec();
} finally {
    $transaction->discard();
}
```

事务结果应逐项检查；Redis MULTI 不是关系数据库回滚事务，某条命令运行错误不一定撤销其他命令。

```php
$redis = redis('mix');
$pipeline = $redis->pipeline();
try {
    $pipeline->get('guide:message')->get('guide:counter');
    $values = $pipeline->exec();
} finally {
    $pipeline->discard();
}
```

管道只是批量传输，不保证原子性；原生 RedisCluster 不支持 pipeline，不能把单机用法直接搬过去。

## WATCH 的两种语义

Mix 保留旧行为：`watch()` 立即 WATCH 并进入 MULTI，返回事务作用域，只能往这个作用域排队：

```php
$redis = redis('mix');
$transaction = $redis->watch('guide:counter');
try {
    $transaction->incr('guide:counter');
    $results = $transaction->exec();
} finally {
    $transaction->discard();
}
```

`exec() === false` 表示 WATCH 冲突。不要在活动作用域中通过外层 manager 读取或修改连接，也不把冲突/断线当作无条件重试许可。

raw 返回原生客户端；phpredis 的 `watch()` 返回布尔结果，不是事务对象。原生的“WATCH → 读取 → MULTI → 排队 → EXEC”流程及异常清理由调用方按客户端 API 管理，不能套用上面的 Mix 链式写法。相关语义见 [Redis WATCH](https://redis.io/docs/latest/commands/watch/)、[phpredis](https://github.com/phpredis/phpredis) 和 [Predis](https://github.com/predis/predis)。

## Cluster、TLS 与 Unix Socket

普通连接之外，可在现有配置中增加 cluster 条目：

```php
$clusterConfig = [
    'type' => 'cluster',
    'host' => ['127.0.0.1:7000', '127.0.0.1:7001', '127.0.0.1:7002'],
    'database' => 0,
    'timeout' => 5,
    'read_timeout' => 5,
    'prefix' => 'my-product:data:',
];
```

将它作为 `config/redis.php` 的命名连接保存后，通过 `redis('raw', 'cluster')` 选择。多键命令/事务须同槽，不支持跨节点全局原子事务。

TLS 配置添加到相应连接，不关闭信任检查：

```php
$tlsOptions = [
    'scheme' => 'tls',
    'context' => ['ssl' => [
        'cafile' => phar_path() . '/data/tls/redis-ca.pem',
        'verify_peer' => true,
        'verify_peer_name' => true,
    ]],
];
```

先部署真实 CA 文件；双向认证再配置 local_cert/local_pk。lib/PHP 客户端需要实际可读的文件，不能把 PHAR 内证书路径当操作系统文件。Linux 同机可用绝对 Socket 路径或 unix:///绝对路径，不与 TLS 或 Cluster 混用。

## 失败、进程与升级

raw 与 Mix 均是同步 I/O，阻塞命令会占用 Worker。持续订阅或长轮询放独立进程；队列使用框架队列连接，不复用普通 Redis 做 BRPOP。

fork 后重新通过框架入口取连接，不跨父子进程保存原生 handler。框架不盲目重放失败的写入，错误可能发生在服务端已经执行之后，业务需要幂等与恢复。不要自行打开原生网络重试来掩盖这类不确定结果。

旧 raw/Mix 曾漏加单机前缀，旧 Mix Cluster 曾默认强加 rcmaker_；迁移时核对确实需要保留的键，框架不会自动扫描或删除它们。更多配置按当前稳定客户端核对，已配置的活动连接不会因临时改 .env 自动切库。
