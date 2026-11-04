# 请求限流

`RC\Helper\Throttler` 使用令牌桶，依赖框架 `cache()` 返回的具体驱动。它不是固定窗口计数，也不是永久配额或计费账本。

## 参数与返回值

```text
check($key, $capacity, $seconds, $cost = 1)
```

| 参数 | 含义 |
| --- | --- |
| `key` | 业务桶标识，建议包含应用、场景、策略版本和 IP/账号 |
| `capacity` | 桶的容量，也决定突发请求上限 |
| `seconds` | 从空桶补满所需秒数，精度为秒 |
| `cost` | 本次消耗的令牌数，默认 1，可按动作成本调整 |

容量、周期、成本须为正整数，成本不超过容量。返回 `true` 才确认扣额，`false` 表示额度不足或参数无效；配置/存储故障及竞争重试耗尽会抛异常，不要吞掉后放行。

## 路由中间件

创建 `support/middleware/ThrottlerMiddleware.php`；中间件统一放这里，不放进应用模型目录。下面以登录接口为例，所有命中同一业务键的工作进程共享额度：

```php
<?php
namespace support\middleware;

use RC\Helper\Throttler;

/** 对登录入口按应用和客户端 IP 限流；通过路由或中间件配置挂载。 */
class ThrottlerMiddleware
{
    /** 额度不足返回 429，正常时交给后续业务；存储异常交由框架处理。 */
    public function handle($request, callable $next)
    {
        static $limiter;
        $limiter ??= new Throttler(cache());
        $application = $request->app['app'] ?? 'index';
        $key = $application . ':login:v1:' . $request->ip();
        if (!$limiter->check($key, 60, 60)) {
            return $request->json(['error' => 'too_many_requests'])
                ->withStatus(429)
                ->withHeaders(['Retry-After' => (string) $limiter->getTokenTime()]);
        }
        return $next($request);
    }
}
```

这允许最多 60 个初始令牌，此后平均每秒恢复 1 个，不是“每个自然分钟清零”。IP 来自框架可信代理配置；不要无条件使用客户端提交的转发头。共享 NAT 用户也会共享额度，必要时同时加入账号级策略。

在现有路由配置中挂载，保留其他路由：

```php
\RC\Route::post('/login', [\app\index\controller\auth::class, 'login'])
    ->middleware([\support\middleware\ThrottlerMiddleware::class]);
```

也可在 `config/middleware.php` 的应用列表里挂载；全局挂载会覆盖更多接口，应相应调整业务键和策略，不要误用登录额度限制整个网站。

## 控制器里限制单个动作

```php
$limiter = new \RC\Helper\Throttler(cache());
$key = 'reports:v1:account-' . $accountId;
if (!$limiter->check($key, 100, 60, 5)) {
    return $req->json(['error' => 'too_many_requests'])
        ->withStatus(429)
        ->withHeaders(['Retry-After' => (string) $limiter->getTokenTime()]);
}
// 通过后继续生成报告。
```

`$accountId` 应来自已验证的登录身份，不直接信任请求参数。多项目共用缓存时要独立前缀；同一未过期桶改变容量/周期会抛出 `LogicException`，发布新策略用版本化键。

管理员确需重置时：

```php
$limiter->remove($key);
```

不要每个请求、每次启动都重置。成功放行或重置后，`getTokenTime()` 为 0；拒绝后返回整数等待秒数，不是保证下一次一定成功的预约。

## 并发、缓存与部署

内置 File、Redis、Memcache、Memcached 提供真正原子的条件扣额。自定义缓存必须实现 `compareAndSwapWithTtl()`，普通 get/set、魔术 Facade 或进程内数组不能替代跨进程原子存储。

Windows 开发可用 File，Linux 多机生产优先共享 Redis。更换驱动后验证正式部署的并发与时钟同步；不同机器的本地 File 目录不共享额度。计时采用系统秒级时钟，时钟回拨会暂停补额，不提供跨节点权威时钟。

缓存过期、驱逐或清理会恢复容量；它不能用于产品授权次数、长期收费额度。底层同步锁/网络仍可能阻塞，高竞争重试有限；网关防护、鉴权和费用控制需要配合，不因为装了限流器就自动具备完整风控。
