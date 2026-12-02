# Windows 多进程

[English](md/windows.en.md)

Windows 通过统一入口启动，不需要 `windows.php`：

```shell
php index.php start
```

框架用独立 PHP 子进程和 Windows 原生共享监听实现多副本，不依赖 fork，也不在请求前增加代理层。Linux 仍使用原生 fork，不受这个配置影响。

## 配置副本数

主 APP 在 `config/worker.php` 中设置：

```php
'count' => 8,           // Linux 进程数
'windows_count' => 2,   // Windows 副本数
```

独立 APP 或自定义进程在 `config/process.php` 中分别设置：

```php
'RC_APP_API' => [
    'type' => 'app',
    'listen' => 'http://127.0.0.1:8681',
    'count' => 4,
    'windows_count' => rcEnv('process.api_windows_count', 1),
],
```

主 APP 的 Windows 副本数在 `config/worker.php` 中设置。API 组的副本数可通过上述 `rcEnv()` 读取 `.env`：

```ini
[process]
api_windows_count = 2
```

自定义组的环境变量名由它的配置决定，上面的 `process.api_windows_count` 不是框架自动推导的约定。同一组的两个 Windows Worker 监听同一端口，`$worker->id` 分别为 `0`、`1`。应用照常用 `bind_process => RC_APP_API` 绑定该组，不需要修改业务路由。

> **重要：**
> **兼容旧项目：未设置 `windows_count` 时每组仍只有一个 Windows Worker**，不会把原来仅用于 Linux 的 `count=16` 突然变成 16 个本地子进程。自定义组不继承主组的 `windows_count`，每组单独设置。

有监听地址且 `windows_count > 1` 时，PHP 需要 `sockets` 扩展及 `socket_wsaprotocol_info_export/import/release` 函数；不具备条件时会明确报错，不会悄悄降为单进程。没有监听地址的后台任务不需要共享 socket。文件监控组只允许一个副本。

## Windows Event

当前 PHP 或 Micro 内置 Windows 版 `event` 扩展时，主 APP、独立 APP 和自定义进程都会选择原生 `Workerman\Events\Event`。没有显式指定其他事件循环时，优先使用 `event`，其次是 `libevent`，两者均不存在时使用 `Select`。

Windows 版 ext-event 使用 `win32` 后端，支持 socket 读写事件和定时器，并可与共享监听的多个 Worker 一起运行。PHP 8.6 CLI 与 PHP 8.6 Micro 已验证双 Worker 的 HTTP、读写回调、定时器、Session、reload 和 stop。框架不把加载了 ext-event 的 Windows 程序强制切换到 Select。

扩展跟随实际执行程序：源码启动检查当前 `php.exe`；打包后检查所选 `micro.sfx`，替换外部 PHP 不会给已有 EXE 增加扩展。

## 查看与重载

在**对应项目目录**执行：

```shell
php index.php status
php index.php reload RC_APP_API
php index.php reload main
php index.php reload
php index.php stop
```

| 命令 | Windows 行为 |
| --- | --- |
| `status` | 显示本项目监督器和各副本 PID，不启动新服务 |
| `reload RC_APP_API` | 仅替换这个组的副本，其他组保持运行；使用当前组定义 |
| `reload main` | 仅替换主 APP 组；若自定义组恰好叫 `main`，用 `process:main` 指定它 |
| `reload` | 重建整个 Windows 计划，重新读取组定义、端口和副本数 |
| `stop` | 停止整个项目；不接受组名，避免误解为只停止一个组 |

修改端口、`windows_count` 或增删组后，使用完整 `reload`，或停止再启动。它不是零停机热升级，重建监听期间可能有短暂中断。Linux 的控制命令和重载行为仍遵循 CLI 主服务的管理规则。

指定组重载会先检查监听地址、协议、SSL/上下文和副本数量；发现这些定义变化时直接提示完整重载，不先停止旧 Worker，避免新配置误用旧共享监听。

修改 `runtime_path` 前先停止项目，再修改并启动；它决定本地控制文件的位置，不能在运行中切换后再用新目录控制旧实例。

运行期间不要删除 `runtime/windows/` 下的锁和控制文件；缓存清理只清理缓存目录。需要清空整个 `runtime/` 时先停止项目。

## 运行边界

- 一个副本退出时，只补拉该副本；短时间连续失败会暂停它的自动重启，并写入 `runtime/logs/windows-supervisor.log`，其余副本继续运行。
- 停止与重载先关闭接收入口、等待连接收尾；超时后只结束本监督器创建的子进程，不扫描或结束其他项目的 PHP。
- PHP 静态属性、数组、单例和数据库连接**不跨副本共享**。共享状态使用框架缓存、Session、数据库或 Redis；不要依赖请求始终落到同一副本。
- Windows 每个副本分别预热自己绑定的静态应用，内存随副本数增加。Linux 仍在 fork 前全局预热，通过写时复制继承。
- Windows 不提供 Linux 的用户切换、信号、后台守护或系统资源配额等价保证。正式部署仍优先使用 Linux，并验证实际数据库、缓存和进程数。

更多配置见[应用进程组](md/app-process.md)和[静态目录与预热](md/static-directory.md)。
