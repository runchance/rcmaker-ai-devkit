# 队列与消费

任务通过 `queue()` 投递，消费者由框架独立进程运行。内置 Redis 队列复用原版 Workerman Redis/RedisQueue，连接、消息边界和生命周期在 RC 适配层处理。无需业务自行启动 Redis 引擎或事件循环。

> 队列使用 BRPOP，**没有 ACK 或可见性超时**。进程取出消息后崩溃可能丢失任务，不能承诺“至少一次”或“恰好一次”。支付、库存等业务必须有持久任务记录、幂等键和对账补偿。

## 配置一个任务进程

下面是 `config/queue.php` 示例。Redis 服务和 PHP 客户端按环境准备：同步生产可用 phpredis 或可选 Composer Predis，Workerman 消费使用框架异步连接。

```php
<?php
return [
    'enable' => true,
    'connection' => [
        'default' => [
            'type' => 'redis',
            'host' => rcEnv('redis.host', '127.0.0.1'),
            'port' => rcEnv('redis.port', 6379),
            'password' => rcEnv('redis.password', ''),
            'database' => 0,
            'timeout' => 5,
            'read_timeout' => 5,
            'queue' => [
                'prefix' => 'my-product:',
                'max_attempts' => 5,
                'retry_seconds' => 5,
            ],
        ],
    ],
    'consumer_process' => [
        'QUEUE_ORDERS' => [
            'handler' => \RC\Helper\Process\QueueConsumer::class,
            'count' => 2,
            'bootstrap' => [\RC\Helper\Db\Medoo::class],
            'constructor' => ['consumer_dir' => BASE_PATH . '/apps/orders/model/queue'],
        ],
    ],
];
```

`enable` 控制框架是否自动启动这些消费者，不代表关闭手动生产。消费进程的 bootstrap 只加载任务实际需要的组件；此例用内置 Medoo，其他数据库引擎应改为对应配置，不要在消费者内调用 `Medoo::start()`。

## 投递

普通 CLI/FPM 没有活动 Workerman 循环时同步发送；Workerman 中 `queue()` 默认异步发送：

```php
queue()->send('orders', ['order_id' => 123]);
queue()->send('orders', ['order_id' => 124], 30);
```

延迟单位为秒，须为非负整数。数据须能正确 JSON 编码，优先传业务编号，不传文件正文或大对象。随机消息 id 是不透明字符串，不代替业务幂等编号。

**send() 没有布尔返回值，不能用它的返回值判断成功。**同步未传回调时，写入失败会抛异常；异步未传回调的远端失败会记录日志。需要异步结果时：

```php
$confirmed = null;
queue()->send('orders', ['order_id' => 125], static function (bool $ok) use (&$confirmed): void {
    $confirmed = $ok;
    // 在这里记录业务投递结果；false 时结合幂等记录处理，不无限立即重发。
});
```

回调可能稍后才发生；`send()` 返回时的 `$confirmed` 不代表最终结果，不要据此马上回复“Redis 已确认”。本地背压可立即失败，网络失败也可能已写入，不能一概理解为“未入队”。

控制器确实需要等待 Redis 确认时，可明确使用同步生产者；这会阻塞当前 Worker 等待一次 Redis 操作，应有合理超时：

```php
$orderId = validator()->check($req->post('order_id'), ['rule' => 'pint', 'range' => [1, PHP_INT_MAX]]);
$producer = \RC\Helper\Queue\RedisQueue\Client::connection('default', null);
$producer->send('orders', ['order_id' => $orderId]);
return $req->json(['submitted' => true])->withStatus(202);
```

Redis 确认也不代表业务消费完成。更高吞吐的异步接口可以先返回本地受理状态，但不能把它写成已确认投递或处理成功。

## 应用自己的消费者

创建 `apps/orders/model/queue/UpdateOrder.php`：

```php
<?php
namespace app\orders\model\queue;

/** 订单应用专用任务；由框架扫描、初始化组件并传入消息。 */
class UpdateOrder
{
    public string $queue = 'orders';
    public string $connection = 'default';
    public int $worker_id = 0;

    /** 示例假定已有 orders(id,state) 表；状态赋值可重复，真实业务仍须设计幂等。 */
    public function handle(array $data): void
    {
        $id = validator()->check($data['order_id'] ?? null, ['rule' => 'pint', 'range' => [1, PHP_INT_MAX]]);
        if (SDB(null)->table('orders')->where('id', $id)->update(['state' => 'processed']) === false) {
            throw new \RuntimeException('Order update failed.');
        }
    }
}
```

消费者没有 HTTP 请求，因此使用 `SDB(null)`，数据库初始化由进程 bootstrap 完成。这里是纯数据库任务，不是表单提交；表单写入继续用自动表单。

| 代码位置 | 命名空间 |
| --- | --- |
| 应用任务 `apps/orders/model/queue/` | `app\orders\model\queue` |
| 全局公共任务 `support/queue/` | `support\queue` |

扫描目录只放有效消费者，不混入基类、说明脚本或普通模型。每类须有公开 `handle($data)`、非空 `queue`（也可为队列名数组）；`connection` 选配置连接。`worker_id` 需要时显式声明，避免动态属性。新增类后按项目 Composer 规则更新自动加载。

## 多应用与独立进程

消费者是独立任务进程，不是 `type=app` HTTP 进程组。`bind_process` 不会自动启动或停止消费者；应用目录只说明代码归属，不隔离 Redis 队列。

- 多进程消费同一队列是竞争分发，不是广播；生产与消费的连接、数据库、前缀和队列名须一致。
- 慢任务与快任务放不同扫描目录和队列，再配置不同消费进程组。不要把父目录和子目录同时扫描，导致重复注册。
- Windows 用于开发，Linux 按部署配置扩展进程数。业务兼容 SQLite/MySQL/PostgreSQL，不写死驱动、路径或 Windows 行为。
- 消费者目录不存在时会提示并返回，不会替用户创建目录。类名和目录映射必须正确。

## 失败、重试与失败钩子

`handle()` 正常返回表示本次处理结束；仅返回 false **不会**触发重试，必须抛异常或 Error。`max_attempts=5` 表示首次执行后最多重试 5 次，共最多 6 次；设为 0，首次失败即进失败队列。

第 N 次重试等待 `retry_seconds × N` 秒，延迟扫描约每秒执行，负载会影响实际时间。不可恢复的任务可以直接终止重试：

```php
throw new \RC\Helper\Queue\RedisQueue\UnretryableException('任务资源已永久删除');
```

失败钩子只修改允许的上下文字段，配置在消费者启动阶段，不放在每个 HTTP 请求里：

```php
queue()->onConsumeFailure(static function (\Throwable $error, array $package): array {
    return ['max_attempts' => 2, 'data' => $package['data']];
});
```

允许返回 `data`、`attempts`、`max_attempts`、字符串 `error`；不能改消息 id、队列、生成时间或延迟。钩子抛错或返回非法修改会记录并沿用原消息，不直接放行。

| Redis 键 | 用途 |
| --- | --- |
| `prefix + {redis-queue}-waiting + 队列名` | 等待消费 |
| `prefix + {redis-queue}-delayed` | 延迟与重试 |
| `prefix + {redis-queue}-failed` | 失败记录 |

这些是兼容的内部协议，不建议业务手写信封。其他 PHP 项目也应复用框架客户端投递；不要复制旧 rand/JSON/lPush 拼装逻辑绕过检查。失败队列没有自动业务补偿或无限保留保障，应监控积压并制定恢复策略。

## 多连接、Cluster 与 TLS

在 `connection` 中增加连接名后，生产端用 `queue('other')`，消费类的 `connection='other'`；不同配置名不自动代表不同服务，仍须设置独立数据库或前缀。

Cluster 用 `type=redisCluster` 和主机数组，数据库只能为 0。默认 `{redis-queue}` 标签使相关键同槽；自定义前缀的首个哈希标签也必须一致且非空，不因增加节点就自动拆散同一队列。

ACL 可使用 username/password；TLS 在连接中配置 `scheme=rediss` 和 `context.ssl`，CA、客户端证书/私钥放外部受控文件，不能关闭证书校验。读取超时须为有限正数，不使用无限等待。网络断开后不会盲目重发已经可能执行的写入。

## 容量与退出

异步默认最多 1024 个未确认公开发送、16 MiB 待发预算，完整 JSON 消息上限 512 MiB；它们是上限，不是预分配内存，也不保证 PHP 堆能容纳这么大的任务。优先传业务 ID，设置与实际内存相适应的限额并监控失败队列。

框架接管正常停止/重载时的队列排空。不要在自定义停止回调中直接 close 全部连接代替它：`close()` / `Client::closeAll()` 是立即中止，不能保证在途任务完成。强杀仍可能丢任务，网络失败可能结果未知；BRPOP 的可靠性限制见 [Redis 官方说明](https://redis.io/docs/latest/commands/brpop/)。
