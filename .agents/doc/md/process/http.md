# 原生 HTTP 进程

需要框架路由、中间件、控制器、Session 和异常处理时，直接用[独立 APP 进程](md/app-process.md)。本页只演示自己处理原生 HTTP 请求，不是另一套 APP 服务。

## 配置

合并到已有 config/process.php：

```php
<?php
return [
    'RC_HTTP' => [
        'handler' => \support\process\Http::class,
        'listen' => 'http://127.0.0.1:8681',
        'count' => 1,
        'reloadable' => true,
    ],
];
```

## 处理类

support/process/Http.php：

```php
<?php
namespace support\process;

use Workerman\Protocols\Http\Response;

/** 原生 HTTP 演示；需要业务 APP 能力时改用 type=app。 */
class Http
{
    /** 三个参数由框架注入，本例仅面向 Workerman。 */
    public function __construct($type, $worker, $timer)
    {
        if ($type !== 'workerman') {
            throw new \LogicException('This example requires Workerman.');
        }
    }

    /** 限制该协议请求大小；不会启用 APP 中间件。 */
    public function onConnect($connection): void
    {
        $connection->maxPackageSize = 65536;
    }

    /** 原生 HTTP Request，不是 RC Request，不调用其上不存在的 json()。 */
    public function onMessage($connection, $request): void
    {
        $connection->send(new Response(200, ['Content-Type' => 'text/plain; charset=UTF-8'], 'hello world'));
    }
}
```

正常 index.php 入口重启后，访问 http://127.0.0.1:8681/。TLS 配置见[自定义进程](md/process.md)，不要仅把 listen 改成一个不存在的协议名。

这里交给原生 Workerman 编解码，APP 的身份验证、Session 提交、静态文件和异常页不会自动执行。需要自定义连接关闭、流式输出或业务错误处理时要明确管理其生命周期；常规业务接口优先 type=app，不在这里再造 Request/Response 分发器。

如确需数据库，在此进程 bootstrap 配置框架组件，再用 SDB(null) 等入口；示例不访问数据库，因此没有无用的数据库依赖，也不在回调中 Medoo::start()。
