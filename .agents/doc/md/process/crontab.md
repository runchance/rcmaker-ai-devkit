# 定时任务

使用框架内置 Cron 解析与计时器，在独立任务进程执行。无需额外安装解析器，也不要在 HTTP 请求里反复注册或在 Linux fork 前注册任务。

## 配置进程

把下面条目合并到已有 config/process.php，保留其他配置；不要覆盖整个文件：

```php
<?php
return [
    'RC_Crontab_Task' => [
        'handler' => \support\process\Crontab::class,
        'count' => 1,
        'default_timezone' => 'Asia/Shanghai',
    ],
];
```

在 support/process/Crontab.php 创建处理类。下面是全局任务，应用专用任务应调用所属 apps/{app}/model 中的业务模型，按需要在本进程配置数据库等 bootstrap，不在回调里调用组件 start：

```php
<?php
namespace support\process;

use RC\Helper\Crontab\Crontab as Task;

/** 框架启动的定时任务进程；停止时释放自己注册的计划。 */
class Crontab
{
    private array $tasks = [];

    /** 框架传入运行类型、Worker、Timer；构造阶段只注册一次。 */
    public function __construct($type, $worker, $timer)
    {
        $this->tasks[] = new Task('*/10 * * * * *', static function (): void {
            echo date('Y-m-d H:i:s'), PHP_EOL;
        }, $type, 'heartbeat');

        $this->tasks[] = new Task('0 2 * * *', static function (): void {
            // 调用应用已有的业务方法；这里不执行耗时演示任务。
        }, $type, 'daily-task');
    }

    /** 框架停止回调；仅取消本对象的任务，不使用 Timer::delAll()。 */
    public function onWorkerStop(): void
    {
        foreach ($this->tasks as $task) {
            $task->destroy();
        }
        $this->tasks = [];
    }
}
```

按正常 index.php 入口重启后生效。默认 count=1 可避免本机每个任务 Worker 都执行一遍，但多主机部署仍需业务幂等或协调；任务名称不提供分布式去重。

## 表达式速查

五段从分钟开始，六段从秒开始；五段的秒固定为 0。

| 表达式 | 执行时间 |
| --- | --- |
| `*/10 * * * * *` | 每分钟第 0、10、20、30、40、50 秒 |
| `5 * * * * *` | 每分钟第 5 秒，不是每 5 秒 |
| `*/5 * * * *` | 每 5 分钟 |
| `50 7 * * *` | 每天 07:50 |
| `0 9 * * MON-FRI` | 周一到周五 09:00 |
| `0 0 L * *` | 每月最后一天 00:00 |
| `0 0 * * FRI#2` | 每月第二个星期五 00:00 |
| `@daily` | 每天 00:00 |

支持列表、升序范围、正步长、命名月份/星期及 L/LW/W/# 等受支持语法，不接受年份或 shell 命令。日与星期都有限定时，保留 RC 旧行为：**必须同时满足**，不是其中一个满足就执行。非法规则在注册时报错，不静默忽略。

## 取消和仅解析

已有活动进程内可注册并显式取消：

```php
$task = new \RC\Helper\Crontab\Crontab('*/10 * * * * *', static function (): void {
    // 实际任务。
}, 'workerman', 'sync');
$id = $task->getId();
$name = $task->getName();
$removed = $task->destroy();
```

destroy/remove 成功返回 true，重复移除返回 false；只影响当前进程。名称不自动去重，禁止克隆注册对象。

只检查规则或取得指定分钟的匹配点，不创建任务：

```php
$parser = new \RC\Helper\Crontab\Parser();
$valid = $parser->isValid('5-15/5 * * * * *');
$times = $parser->parse('5-15/5 * * * * *', 0, 'UTC');
```

这里 times 为 [5, 10, 15]；时间戳 0 不是当前时间，parse 返回该本地分钟的全部匹配点，**不是下一次运行时间查询**。解析时区只影响本次计算，不修改进程时区。

## 执行边界

任务在普通 Workerman 事件循环中顺序执行，长时间阻塞会延迟其他任务。耗时工作按需放框架队列或独立进程，不因此开启 Workerman 协程。

新增任务不补执行注册前的秒；进程退出或整分钟跳过没有持久化补偿，也不是硬实时调度。异常交给原事件循环错误处理，不能假设任务失败后进程一定继续运行。Linux 扩展进程数不等于任务自动分片，Windows 开发也不代表多个进程共享任务对象。

Swoole 只保留旧桥接，不新增相关能力。底层使用稳定 cron-expression，RC 的秒级扩展、日/星期同时满足以及生命周期策略由适配层提供；不要绕过框架另写轮询调度器。
