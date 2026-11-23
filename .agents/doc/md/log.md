# 访问日志

这是框架内置的 **CLI 访问日志**，不是通用业务日志或持久化审计账本。默认关闭；开启后由独立日志进程批量写盘，不在 APP 请求中同步写文件。异常日志见[异常处理](md/exception.md)。

## 开启

在已有 config/app.php 中设置 cli_log，保留其他配置：

```php
$accessLogSettings = ['cli_log' => true];
```

把这个字段合并到配置返回数组，不是新增一个名为 accessLogSettings 的配置项。现有项目如果该字段通过 rcEnv('app.cli_log', false) 读取，才可用对应 .env 开关；硬编码 true/false 的配置不会被 .env 自动覆盖。

主服务的 `config/worker.php` 可按需合并：

```php
$loggerSettings = [
    'logger_listen' => 'text://127.0.0.1:8689',
    'logger' => [
        'flush_interval' => 3.0,
        'max_buffer_bytes' => 4 * 1024 * 1024,
        'max_buffer_records' => 8192,
        'max_connections' => 1024,
        'idle_seconds' => 90,
    ],
];
```

未设置 logger 时使用上述默认值。框架自动注册日志进程，不需再在 config/process.php 重复增加 Logger。主 APP 或独立 APP 的请求都可记录；关闭主 APP 并不等于所有独立 APP 都停止。FPM 不通过这套 CLI 日志进程，Swoole 仅保留旧兼容分支。

## 文件与格式

文件固定写到外部 `runtime_path() . '/logs'`，二进制中也不写进 PHAR。普通应用的文件格式仍为：

```text
rcmaker_access_[index]_2026-11-03.log
2026-11-03 12:00:00[CLI][APP] - [127.0.0.1] - "GET /index HTTP/1.1" - 200 "https://example.com" "Mozilla/5.0"
```

日期按记录自身时间及日志进程时区选择，不按稍后刷盘时间分文件。应用特殊字符会安全编码；路径、Referer 和 User-Agent 有字节上限，控制字符转义，防止一条记录伪造下一行。这里的“状态”是框架准备发送的状态，不证明客户端完整收到了正文。

新建 POSIX 目录/文件使用受限权限，已有目录权限不擅自修改。日志可能含路径及来源信息，不能放公开静态目录，也不应把密码、Token 或个人敏感数据加入 URL。

## 性能与失败边界

| 位置 | 行为 |
| --- | --- |
| APP 发送端 | 每进程复用一个异步发送器；有限缓冲，健康连接不逐请求重连 |
| 日志进程 | 按文件聚合；到批次阈值提前刷盘，受总字节/条数上限限制 |
| ok 回复 | 只表示接收/心跳，不表示 fsync、事务提交或磁盘持久化 |
| 过载/磁盘故障 | 可丢日志并限频告警，不让访问日志故障变成业务 500 |
| 正常退出 | 尝试刷新已接受记录；强杀、断网和结果不明确时不保证完整排空 |

不要把这里的 ACK 当付款、权限变更等业务审计的确认。无结果重试可能重复，部分写入不能回滚；需要可靠业务审计，应通过应用自己的持久记录、幂等和恢复流程实现。

监听协议无认证，只用于受控内部通信，不能开放公网。建议本机数字 IP；端口冲突时修改现有 logger_listen 并重启相关进程。日志保留、轮转与磁盘配额由部署环境管理。

## Desktop 启动日志

窗口启动错误写入 `runtime_path() . '/logs/desktop.log'`，例如目标扩展缺失或首页没有就绪。macOS 的 `.app` 和 `.bin` 都从外层交付目录读取并使用 `runtime/`。见 [打包桌面应用](md/desktop.md)。

## 观测

```php
$sender = \RC\Helper\Process\AccessLogClient::statistics();
```

读取统计不建立连接。queued/acknowledged/dropped 和 pending_bytes 属于当前发送进程，重启归零；acknowledged 包含心跳，未知在途丢失不能精确按条统计。日志进程已有 Logger 对象还可读取 statistics()，但不要在业务控制器另建一个 Logger。

更改日志开关、监听或容量配置后重载/重启对应进程；不在每次请求中动态切换。客户端 IP 遵守[请求的可信代理策略](md/request.md)，不能把日志 IP 当作登录身份。
