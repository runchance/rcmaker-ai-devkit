# 自定义进程

配置写在 config/process.php，只在 CLI 常驻运行中启动。新代码以 Workerman 为主；Swoole 仅保留旧兼容，不再把两套运行模型混进同一个入门例子。

## 先选进程类型

| 需求 | 选择 |
| --- | --- |
| 独立端口，但继续使用路由、控制器、中间件、Session、静态文件和异常处理 | type=app，见[应用进程组](md/app-process.md) |
| 自己处理 HTTP/TCP/Text/WebSocket 原生连接 | handler 监听进程，见下方协议示例 |
| 定时任务、消费队列、开发文件监控 | 不设置 listen 的独立任务进程 |

普通 handler 不自动进入 APP 请求链，不自动获得 HTTP 鉴权/JSON 响应。不要为了多一个业务 HTTP 端口，复制一套 APP 分发器。

## 最小配置

把实际需要的条目合并进已有返回数组，不要覆盖项目其他进程：

```php
<?php
return [
    'RC_TCP' => [
        'handler' => \support\process\Tcp::class,
        'listen' => 'tcp://127.0.0.1:8683',
        'count' => 1,
        'reloadable' => true,
    ],
];
```

Tcp 类见 [TCP 示例](md/process/tcp.md)。handler 可以是完整类名；旧短名 'Tcp' 仍从 support/process/Tcp.php 加载相应类。连接、计时器和数据库初始化不要写在类文件顶层，以免 Linux fork 前就创建资源。

## 构造参数与依赖

框架在所属 Worker 启动时注入前三个参数：

```text
__construct($type, $worker, $timer, ...自定义参数)
```

constructor 追加参数按配置值的顺序传入，不是按键名自动注入。不要用 type/worker/timer 保留键覆盖框架对象。依赖组件交给该进程 bootstrap，公共函数文件通过 autoload 加载：

```php
$processOptions = [
    'bootstrap' => [\RC\Helper\Db\Medoo::class],
    'autoload' => [BASE_PATH . '/apps/functions.php'],
    'default_timezone' => 'Asia/Shanghai',
];
```

仅在该进程实际需要数据库时合并 Medoo bootstrap；原生回显例子不需要数据库。普通 handler 使用自己配置的 bootstrap/autoload，不应假定继承主 APP 的全局引导；type=app 的追加/覆盖规则另见应用进程组。业务不在 onMessage 中调用组件 start()。

## 常用配置

| 字段 | 说明 |
| --- | --- |
| handler / listen | 处理类 / 协议地址；无 listen 表示任务进程 |
| count | Linux 的该组子进程数，不是连接数 |
| windows_count | Windows 专用副本数，未设置时为 1；每组独立设置，监听组多副本需要 sockets |
| user / group | Linux 运行身份，注意文件和低端口权限 |
| reloadable | Workerman 子进程是否因 reload 重启；false 仍可收到 onWorkerReload |
| reusePort | 内核连接分配，不按域名路由，不保证 Windows 端口复用 |
| ssl / context | TLS 传输及证书上下文 |
| bootstrap / autoload / constructor | 所属进程引导、函数文件和构造参数 |
| default_timezone | 所属进程时区，不在每个回调中修改全局时区 |

memory_limit、max_request 等 APP 回收/限制应使用 type=app 的配置，不能把普通 handler 中没有消费的字段当成已实现的资源配额。PHP 内存限制也不等于操作系统 CPU/内存硬配额。

## 独立 APP 与绑定

```php
<?php
return [
    'RC_APP_API' => [
        'type' => 'app',
        'listen' => 'http://127.0.0.1:8682',
        'count' => 4,
        'default_app' => 'api',
        'max_request' => 500000,
        'memory_limit' => '256M',
    ],
];
```

在 config/app.php 的 app 数组中为 api 设置 bind_process=RC_APP_API。未设置绑定只归主 APP；目标组未启动不会回退到主 APP。不同组使用不同内部端口，前面再按域名反向代理，不依赖 reusePort 猜测请求会落在哪组。

静态应用也绑定独立 APP 组并开启必要预热。Linux 在 fork 前全局预热，子进程写时复制继承；Windows 按绑定组预热，不是跨平台共享可变 PHP 内存。配置教程、同组多应用及静态应用见[应用进程组](md/app-process.md)。

## 回调与生命周期

实现公开可调用的方法，框架在启动时绑定；构造完成后调用一次该处理对象的 onWorkerStart，不要再由业务手工绑定或调用 runAll。

| 回调 | Workerman 参数 |
| --- | --- |
| onWorkerStart / onWorkerReload / onWorkerStop | Worker |
| onConnect / onClose / onBufferFull / onBufferDrain | Connection |
| onMessage | Connection、协议解码后的数据 |
| onError | Connection、错误码、错误信息 |
| onWebSocketConnect / onWebSocketConnected | Connection、原生 HTTP Request |
| onWebSocketClose | Connection |
| onWebSocketPing / onWebSocketPong | Connection、控制帧数据 |

本次补齐 Workerman 5 的重载、握手完成、WebSocket Close/Ping/Pong 绑定。已有公开回调签名不变；真实原生回调若不可调用，在启动时明确拒绝，避免监听已启动后才报错。旧混合运行时的非原生兼容方法不因此变成 Workerman 事件。静态主进程钩子不是每个 handler 的实例回调，不把 Swoole 专有事件硬套到 Workerman。

Linux 新增、删除进程，或改变端口、count、启动定义后完整停止再启动；普通 reload 不会重建主进程配置，通常影响所有可重载组，不是按应用选择性重启。Windows 使用单独的 `windows_count`，支持项目级 `reload` 重读计划和 `reload 组名` 替换指定组，详见[Windows 多进程](md/windows.md)。Linux 原生 fork 逻辑不变。

```shell
php index.php start
php index.php stop
php index.php start -d
```

-d 用于 Linux 等支持的后台运行，Windows 直接使用统一 index.php，不依赖旧 windows.php。二进制默认无参数按 start，控制命令沿用相应可执行文件入口。

## TLS 与安全

HTTP 和 WebSocket 保持 http:// / websocket:// 监听声明，按需要在相同进程条目启用 TLS：

```php
$tlsOptions = [
    'ssl' => true,
    'context' => ['ssl' => [
        'local_cert' => phar_path() . '/data/tls/server.crt',
        'local_pk' => phar_path() . '/data/tls/server.key',
    ]],
];
```

证书部署后客户端使用 https:// / wss://。这里是操作系统读取的外部文件，不把 PHAR 内路径或私钥放公开目录。示例不默认关闭证书验证或开启自签名信任；客户端验证及双向认证按实际证书策略配置。

示例默认回环地址，不是可直接公开的生产 RPC。对外前必须有认证、消息长度、连接/超时、背压和资源策略；HTTP 业务优先复用 APP。协议详见 [HTTP](md/process/http.md)、[TCP](md/process/tcp.md)、[Text](md/process/text.md)、[WebSocket](md/process/websocket.md)。内置任务见[队列](md/queue.md)、[定时任务](md/process/crontab.md)、[文件监控](md/process/filemonitor.md)，已有能力不另写轮询器或队列。
