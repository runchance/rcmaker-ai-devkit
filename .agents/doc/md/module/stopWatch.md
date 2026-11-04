# 计时器

用 `RC\Stopwatch` 开始计时，`stopwatch($name)` 停止并读取结果。底层复用原版 Symfony Stopwatch，不需要联网或关闭任何 TLS 校验来测试。

## 统计一段代码

下面是控制器动作内代码，`$req` 由框架传入：

```php
\RC\Stopwatch::start('report:prepare', 'business');
$sum = array_sum([1, 2, 3, 4]);
$result = stopwatch('report:prepare');
return $req->json(['sum' => $sum, 'measurement' => $result]);
```

返回 `time` 和 `memory`：

| 字段 | 含义 |
| --- | --- |
| `time` | 已完成计时周期的总耗时，浮点毫秒；未开始的事件返回整数 0 |
| `memory` | 各已完成周期结束时采样到的 PHP 已分配内存最大值，字节 |

`memory` **不是内存净增、进程 RSS，也不保证捕获中途已释放的峰值**。计时器有自己的成本，短代码结果为 0 也可能只是采样精度；经 JSON 编码后的 `0.0` 也可能显示成 `0`，不能据此判断计时精度或推导整个接口 RPS。

## 重叠计时

```php
\RC\Stopwatch::start('import:total');
\RC\Stopwatch::start('import:parse');
$count = count([1, 2, 3]);
$parse = stopwatch('import:parse');
$total = stopwatch('import:total');
```

停止内层不会删除仍在运行的外层。根分区全部空闲时，辅助函数会释放记录，避免常驻进程不断积累。

要保留事件明细，用 `Stopwatch::stop()` / `getEvent()`，最后显式 `reset()`。`lap()` 结束当前周期并立即开始下一周期；读取 duration 不会自动停止还在运行的事件。

## 分区与明细

```php
\RC\Stopwatch::openSection();
\RC\Stopwatch::start('parse', 'import');
$count = count([1, 2, 3]);
\RC\Stopwatch::stop('parse');
\RC\Stopwatch::stopSection('import');
$events = \RC\Stopwatch::getSectionEvents('import');
$milliseconds = $events['parse']->getDuration();
\RC\Stopwatch::reset();
```

第一次调用就可以打开分区。旧两参数写法 `stopSection($ignoredEvent, $id)` 和 `getSectionEvents($ignoredEvent, $id)` 仍保留，新代码用单个 ID 即可；无效分区会明确报错。

## 框架统计与任务隔离

需要观察框架和控制器阶段时，在现有环境配置中开启 `app.count=true`，再读取保留名称：

```php
return $req->json([
    'framework' => stopwatch('__frame__'),
    'controller' => stopwatch('__controller__'),
]);
```

不开统计不会自动产生这些测量。保留的 `__frame__`、`__controller__` 和原生 `__root__` / `__section__*` 不作为业务事件名。

静态门面属于当前进程，不是协程/Fiber/异步上下文。彼此交叠的后台任务使用独立对象：

```php
$timer = new \RC\Helper\Stopwatch\Stopwatch(true);
$timer->start('job');
$value = array_sum([1, 2, 3]);
$event = $timer->stop('job');
$milliseconds = $event->getDuration();
$timer->reset();
```

独立对象不会随 HTTP 请求自动清空，长期任务应控制事件数量并重置。生产环境通常关闭框架统计，只在需要定位问题时开启。

旧 `RC\Helper\Stopwatch\...` 类名通过别名复用原版 [Symfony Stopwatch](https://symfony.com/doc/current/components/stopwatch.html)，默认独立引擎使用整数毫秒，构造参数 `true` 才启用小数精度；框架门面已启用小数精度。

