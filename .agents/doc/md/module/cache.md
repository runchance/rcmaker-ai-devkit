# 缓存

统一通过 `cache()` 访问框架缓存，业务不自行初始化底层 ThinkCache。Windows 开发默认 File 即可；Linux 多机部署切换共享 Redis，业务代码不需要换成另一套缓存 API。

## 配置与驱动

在框架 bootstrap 中保留 `RC\Helper\Cache\Raw`。下面是 `config/cache.php` 示例；Redis 连接按实际环境配置，不影响默认 File 的独立使用：

```php
<?php
return [
    'default_frame' => 'raw',
    'default' => rcEnv('cache.type', 'file'),
    'driver' => [
        'file' => [
            'type' => 'File',
            'path' => runtime_path() . '/cache/',
            'prefix' => 'my-product',
            'expire' => 0,
        ],
        'redis' => [
            'type' => 'Redis',
            'host' => rcEnv('redis.host', '127.0.0.1'),
            'port' => rcEnv('redis.port', 6379),
            'password' => rcEnv('redis.password', ''),
            'database' => 0,
            'timeout' => 5,
            'read_timeout' => 5,
            'prefix' => 'my-product:cache:',
            'expire' => 0,
        ],
    ],
];
```

支持 File、Redis、Memcache、Memcached。后两者需要对应 PHP 扩展；**PHP 8.5 版本不再支持 WinCache**，旧类会明确提示迁移，不静默改存储。

`default` 对应 `driver` 中的连接名。Redis Cluster 仍使用 `Redis` 驱动，把 `host` 设为种子地址数组，数据库只能为 `0`。原版 ThinkCache 的 `stores` 在 RC 配置中对应 `driver`。

## 读写与有效期

以下为控制器动作内代码，`$req` 由框架传入：

```php
$cache = cache();
if (!$cache->set('guide:profile:42', ['id' => 42, 'name' => 'Tom'], 300)) {
    throw new \RuntimeException('Cache write failed.');
}
return $req->json($cache->get('guide:profile:42', []));
```

| 有效期 | 行为 |
| --- | --- |
| 省略第三参数 | 使用驱动配置中的默认值 |
| 正整数 | 多少秒后过期 |
| `0` | 不主动过期，仍可能被后端驱逐或清理 |
| 负整数 / 已过期日期 | 删除对应缓存，不会变成永久缓存 |
| `DateTimeInterface` / `DateInterval` | 按指定到期时间或相对间隔计算 |

```php
$cache = cache();
$cache->set('guide:deadline', 'ready', new \DateTimeImmutable('+1 hour'));
$cache->set('guide:interval', 'ready', new \DateInterval('PT10M'));
```

`get($key, $default)` 未命中才返回默认值，已缓存的 `null`、`false`、`0`、空字符串仍是有效命中。数组直接存取，不要再手动序列化一遍。

默认只接受标量和数组，不缓存 Request、模型或服务对象。可信值对象需要明确的 `allowed_classes` 白名单；自定义序列化回调自行负责安全性，不能将可写缓存视为不可信对象的沙箱。

## 常用操作

```php
$cache = cache();
$cache->set('guide:counter', 1, 60);
$increased = $cache->inc('guide:counter', 3); // 4
$decreased = $cache->dec('guide:counter', 2); // 2
$cache->set('guide:list', ['a'], 60);
$cache->push('guide:list', 'b');
$items = $cache->get('guide:list'); // ['a', 'b']
$cache->set('guide:once', false, 60);
$once = $cache->pull('guide:once'); // false，同时删除该键
$cache->delete('guide:counter');
```

计数只用于整数值，避免对数字字符串或浮点数作计数。普通 `push()` 最多保留 1000 项；它不是队列，用后台队列时使用框架 `queue()`。

RC 驱动额外支持带初始期限的计数：

```php
$count = cache()->inc('guide:attempts', 1, 60);
```

第三参数只在计数器不存在时建立期限，后续递增不续期。不要假定任意第三方驱动都支持这个 RC 扩展。

## 未命中时计算

```php
$value = cache()->remember('guide:summary', static function (): array {
    return ['total' => 42];
}, 60);
```

命中不执行闭包，也支持缓存 `false` / `null`。`remember()` **不是分布式锁**，并发未命中可能多次执行闭包；不要把扣款、发短信或其他不可重复的写操作放进去。

## 标签与清理

```php
$cache = cache();
$cache->tag(['guide:users', 'guide:reports'])->set('guide:report:42', ['ready' => true], 300);
$before = $cache->get('guide:report:42');
$members = $cache->getTagItems('guide:users');
$tagKey = $cache->getTagKey('guide:users');
$cache->tag('guide:reports')->clear();
$after = $cache->get('guide:report:42', 'missing');
```

标签不会改变读取方法。`getTagItems()` 返回驱动内部缓存标识，用于诊断，不保证是原始逻辑键或跨驱动相同的格式。也可使用 `tag($name)->append($key)` 将已有键加入标签。`clear()` 清理当前驱动/前缀，不应当作业务请求里的常规操作；标签清理与并发写入不是跨全部键的事务。

File 的 `prefix` 是单个安全目录名；Redis 应使用唯一非空前缀，例如 `product:cache:`。需要独立清理的 Redis 前缀不能相互包含。RC 不对 Redis 执行 FLUSHDB，也不对共享 Memcache 执行全局 flush。

## 切换连接与生产部署

```php
$default = cache();
$file = cache('raw', 'file');
$redis = cache('raw', 'redis'); // 使用前先准备对应服务和 PHP 客户端。
```

业务通常只使用默认连接。确需独立配置时再选择连接名，不修改共享原生 `handler()` 的数据库、前缀或序列化选项。

- File 目录必须位于可写的外部 `runtime_path()`，不能放在只读 PHAR 内。客户数据库和持久文件不属于缓存目录。
- Redis 优先 phpredis；未安装时可使用兼容的可选 Predis。ACL、TLS、Unix Socket 和 Cluster 应按实际运行环境配置，连接失败不降级成另一种存储。
- 多进程通过框架驱动重新取得连接，不保存原生 handler 跨 fork 使用，也不要在主进程里预热业务 Socket。
- Windows File 通过不等于 Redis 并发、Cluster 或多机部署已验。计数、锁、限流等功能上线前要用正式缓存验证。
- Memcache/Memcached 服务必须只允许可信写入者，扩展自身可能先于 RC 解码对象，不能仅靠 `allowed_classes` 保护任意共享服务。

底层复用原版 [ThinkCache](https://github.com/top-think/think-cache)。源码、框架原子扩展和升级边界分别处理，不把 RC 扩展冒称为原版 API。




