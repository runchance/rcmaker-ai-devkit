# 框架架构

rcmaker 把应用初始化、常驻运行和独立交付放在同一个 Composer 包里。项目目录属于开发者；框架负责运行时与工具，更新框架依赖不会重写项目自己的应用和配置。

![rcmaker 从源码项目到独立可执行程序的结构](../../img/rcmaker-flow.svg)

## 安装、运行与打包

| 操作 | 入口 | 说明 |
| --- | --- | --- |
| 初始化 | `composer require runchance/rcmaker-php` | 首次安装时生成项目入口、应用和配置；已有文件保留 |
| 运行 | `php index.php start` | 初始化 Worker，按应用和进程组处理 HTTP 与后台任务 |
| 交付 | `php index.php interact` | 在私有副本中组装 PHAR 与 PHP Micro，可选源码和静态资源保护 |

### Composer 安装不会启动业务

项目的 `index.php` 定义 `ROOT_PATH`，加载 Composer 后进入框架 `Runtime.php`，由 `Rcmaker::start()` 分派 CLI、FPM 或脚本模式。Composer 插件只处理安装与初始化，不应启动 APP 或连接业务数据库。

### 一个工程可以承载多组 HTTP 进程

`config/app.php` 声明应用与域名；`config/process.php` 声明独立进程组。未设置 `bind_process` 的应用由主 APP 处理，绑定后的应用只在指定组生效。独立 APP 组继承路由、中间件、控制器、Session、静态文件和异常处理管线；普通 handler 进程没有这条完整 HTTP 管线。

需要独立端口、进程数或单独重启时，可以配置 [应用进程组](md/app-process.md)。Vue、React 或原生 HTML 页面不要求单独的进程组。

## 项目文件放在哪里

| 文件或目录 | 谁来维护 | 独立程序中的位置 |
| --- | --- | --- |
| `apps/`、`config/`、`support/` | 项目开发者 | 通常在 PHAR 内 |
| `public/`、`view/` | 项目开发者 | 默认在 PHAR 内，只读使用 |
| `data/` | 业务持久数据、资料与上传文件 | 可执行文件旁的外部目录 |
| `runtime/` | 日志、临时缓存、文件 Session 等 | 外部可重建目录 |
| `build/` | 构建输出与交付缓存 | 开发阶段使用，不是业务数据 |
| `vendor/runchance/rcmaker-php/` | Composer 管理的框架 | 打包时随项目纳入 |

`phar_path()` 在源码模式指向项目根，在二进制模式指向可执行程序所在目录。持久文件优先使用 `phar_path() . '/data'`。`BASE_PATH` 是当前应用代码根，打包后可能是 `phar://` 路径，不应拿它写数据库、上传文件或运行缓存。

## 相关文档

[请求处理](md/concepts/lifecycle.md) 介绍一次请求的执行和清理过程；[常用接口](md/reference/api-contracts.md) 列出组件的调用方式和返回值；[前端与静态交付](md/guides/frontend-delivery.md) 说明前端构建与部署。

本手册维护统一包 `runchance/rcmaker-php`。旧分离框架停止维护，其资料仅保留在 [历史与迁移](md/legacy.md)。
