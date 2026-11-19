# PHP-CLI 模式

## 环境要求

Linux、macOS 和 Windows 都统一使用 `php index.php start`。Windows 由框架内置主控按进程组启动主 APP、自定义 APP 和普通进程，适合本地开发验证；正式的多进程部署和资源治理仍建议使用 Linux。

1. PHP 8.5.12 或更高版本。
2. Linux 多进程模式必须安装 [pcntl 扩展](http://cn2.php.net/manual/zh/book.pcntl.php)；Windows 不需要。
3. Linux 多进程模式必须安装 [posix 扩展](http://cn2.php.net/manual/zh/book.posix.php)；Windows 不需要。
4. 推荐安装 [event 扩展](http://php.net/manual/zh/book.event.php)。
5. 需要启用以下函数。某些集成环境可能会默认禁用其中一部分函数：

```text
stream_socket_server,
stream_socket_client

pcntl_signal_dispatch,
pcntl_signal,
pcntl_alarm,
pcntl_fork

posix_getuid,
posix_getpwuid,
posix_kill,
posix_setsid,
posix_getpid,
posix_getppid,
posix_getpwnam,
posix_getgrnam,
posix_getgid,
posix_setgid,
posix_initgroups,
posix_setuid,
posix_isatty
```

## 启动项目

以 debug（调试）方式启动：

```shell
php index.php start
```

终止运行：

```text
ctrl + c
```

以 daemon（守护进程）方式启动：

```shell
php index.php start -d
```

终止运行：

```shell
php index.php stop
```

平滑重启：

```shell
php index.php reload
```

> 以 debug 方式启动时，代码中的 `echo`、`var_dump`、`print` 等输出会直接显示在终端。

> 以 daemon 方式启动后，标准输出会按服务日志配置重定向。具体文件位置请查看 `config/worker.php` 中的 `stdout_file`。

## 启动 Banner

`config/app.php` 中 `cli_banner=true` 时，框架显示默认的 rcmaker 启动信息。项目可以在 `config/banner.php` 自定义名称、版本、颜色与进程列表。具体设置见 [启动界面](md/banner.md)。

## 支持库

### 默认 CLI 模式

新项目默认使用内置 CLI 常驻服务，直接执行 `php index.php start` 即可。监听地址、进程数、日志路径等在 `config/worker.php` 中维护。

只有需要切换运行模式时，才修改 `config/app.php` 中的 `cli_frame` 及对应配置。

### Swoole

Swoole 需要独立安装 Swoole 扩展，请参考 [安装 Swoole](http://wiki.swoole.com/#/environment)。

在 `./config/app.php` 或 `.env` 中配置：

```ini
app.cli_frame = swoole
```

Swoole 配置文件为 `./config/swoole.php`。

## Swoole 模式说明

Swoole 支持异步和协程模式，默认使用协程模式。协程模式下进程相对独立，`bootstrap.php` 中的回调类不共享；如果自定义进程也需要载入回调类，请在 `./config/process.php` 中为对应进程配置 `bootstrap`，可参考示例 `RC_HTTP`。

切换为异步模式时，可以在 `./config/swoole.php` 或 `.env` 中配置：

```ini
swoole.coroutine = false
```

## 服务管理命令

当以 daemon 方式启动项目后，支持以下命令：

查看状态：

```shell
php index.php status
```

查看连接状态：

```shell
php index.php connections
```
