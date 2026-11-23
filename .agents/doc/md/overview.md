# 框架概览

**rcmaker 是面向应用交付的 PHP 框架。** 日常使用 PHP 和 Composer 开发，部署时可选择 CLI 常驻服务或传统 PHP-FPM；需要交付给客户时，可将运行环境、代码和依赖封装为独立程序。框架不绑定前端模板。

![PHP 项目从开发、运行到独立交付的路径](../img/rcmaker-flow.svg)

## 适合哪些项目

| 场景 | rcmaker 提供的能力 |
| --- | --- |
| API 与业务后台 | 控制器、路由、中间件、Request / Response |
| 多应用系统 | APP 进程组分别配置监听、进程数与回收策略 |
| 后台任务与长连接 | 自定义进程、Cron、队列、TCP 与 WebSocket |
| 内网工具及商业软件 | CLI 和原生 WebView 桌面交付，可选源码保护 |
| 静态网站与管理界面 | 应用级静态目录、gzip、按需预加载 |

框架统一运行入口与组件生命周期，不代替业务的权限、事务和数据模型。特殊场景仍可使用与当前 PHP 版本兼容的稳定 Composer 依赖。

## 运行方式

### CLI 常驻运行

CLI 服务在启动时加载配置、数据库支持类和中间件，之后持续处理请求。框架会清理每次请求的状态；业务中的静态变量、单例和延迟回调同样不能保留当前用户或 Request。

[请求处理](md/concepts/lifecycle.md) 介绍常驻服务、协程模式、PHP-FPM 和 Windows 多进程的行为。

### FPM / PHP-MOD

已有 Nginx、Apache 或 FPM 环境时，仍可使用传统 Web 入口。FPM 不会自动启动 `config/process.php` 的后台服务；如果依赖定时器或消费者，应单独部署。

### 独立 APP 组

只有需要隔离端口、进程数、重启或资源预算时，才在 `config/process.php` 定义 `type => 'app'`，并通过 `config/app.php` 的 `bind_process` 绑定应用。否则使用主 APP。不同进程组不可依赖同一 IP:port 的 `reusePort` 按域名分流。

## 数据与组件

新项目默认使用 Medoo + SQLite、文件缓存和文件 Session，需要 PHP 启用 `pdo_sqlite`。可按部署情况切换 MySQL、PostgreSQL、Redis，而不是因运行在 Linux 就强制引入外部服务。

常见能力包括 [Validator](md/module/validation.md)、[AutoForm](md/module/autoform.md)、[SDB](md/db/sdb.md)、[Token](md/module/token.md)、[Curl](md/module/curl.md)。先看 [API 契约速查](md/reference/api-contracts.md)，再按需阅读详细章节。

## 前端自由选型

rcmaker 可以提供原生 HTML、模板页面，以及 Vue、React 或已有后台的编译产物。前端是否拥有独立 APP 组，由容量和交付边界决定，与 UI 库无关。参考 [前端接入与交付](md/guides/frontend-delivery.md)。

## CLI 与桌面交付

`php index.php interact` 使用构建副本生成 PHAR，再附加到目标 PHP Micro。CLI 适合服务和命令行工具。Desktop 可选择静态应用作为窗口首页，见 [打包桌面应用](md/desktop.md)。两种模式都支持按需精简与代码、资源保护，上传文件、SQLite、日志和缓存留在交付目录。

## 使用建议

- 空接口 RPS 不代表实际数据库或外部 API 业务吞吐，性能以同机同负载测试为准。
- 代码保护不是不可逆向保证。浏览器收到的静态资源仍可被查看。
- 输入合法不等于有权访问，Redis Queue 也没有内置持久 ACK。
- 新增 APP 组、变更监听或静态预热资源时，需要按平台判断重载还是完整重启。

[5 分钟开始](md/quick-start.md) | [API 实践](md/guides/api-service.md) | [交互式构建](md/interact.md)

rcmaker 基于 Apache License 2.0 开源，源码见 [runchance/rcmaker-php](https://github.com/runchance/rcmaker-php)。旧版分离框架已停止维护，仅保留[迁移资料](md/legacy.md)。
