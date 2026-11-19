# 项目目录

`runchance/rcmaker-php` 在首次初始化时生成一个最小可运行项目。入口、业务代码、配置和资源由当前项目维护；框架依赖由 Composer 管理，升级时不会自动覆盖项目文件。

## 新项目的初始结构

```text
my-app/
├── apps/
│   ├── index/controller/index.php  默认控制器
│   └── functions.php               项目公共函数
├── config/                         应用、进程及组件配置
├── public/index.php                FPM / PHP-MOD 入口
├── support/middleware/             全局、应用、路径中间件
├── view/                           视图模板
├── vendor/runchance/rcmaker-php/   框架包
├── index.php                       统一应用入口
├── composer.json                   Composer 配置
├── .env                            最小启动选项
├── .env.example                    完整选项参考
└── windows.bat                     仅 Windows 初始化时生成
```

`data/`、`runtime/` 与 `build/` 按需创建。新项目不生成 `windows.php`，也不生成根级 `scripts/` 或 `tools/`。打包和其他交付操作使用 `php index.php interact`。

## 业务代码放在哪里

| 位置 | 适合放入 | 不建议放入 |
| --- | --- | --- |
| `apps/<app>/controller/` | HTTP 控制器 | 长时间运行的后台消费者 |
| `apps/<app>/model/` 等职责目录 | 当前应用的模型、领域逻辑、应用内启动代码 | 与本应用无关的公共基础设施 |
| `apps/functions.php` | 简短且无状态的项目级辅助函数 | 当前用户、Request 或 Session |
| `support/middleware/` | 统一的认证、审计和路径中间件 | 每个应用重复的同类实现 |
| `support/process/` | 普通自定义进程的 handler | APP 组的整套 HTTP 管线 |
| `config/*.php` | 运行配置、组件连接、应用归属 | 上传文件、用户记录 |
| `public/` | 可公开访问的静态资源 | 未经鉴权不得下载的资料 |
| `view/` | 模板与服务端页面 | 持久业务数据 |

所有中间件实现统一放在 `support/middleware/`，作用范围在 `config/middleware.php` 指定。其他服务只被一个应用使用时，应留在对应 `apps/<app>/`；确需跨应用复用时才放入 `support/`。

## 持久数据与运行状态

`phar_path()` 在源码项目中指向项目根目录，在独立程序中指向可执行文件所在目录。持久文件从它的 `data/` 子目录定位：

```php
$databaseDirectory = phar_path() . '/data/database';
$documentDirectory = phar_path() . '/data/docs';
```

- **`data/`：** SQLite 及 `-wal` / `-shm`、业务文件、上传内容和其他需要备份的资料，不随清理缓存、重启和升级整体删除。
- **`runtime/`：** 日志、文件 Session、临时状态和可重建缓存；清理前先确认运行进程。
- **`build/`：** 交付程序和构建缓存，不承载在线业务数据。

PHAR 中的 `apps/`、`config/`、`public/`、`view/` 通常只读。需要独立更新的前端资源可以通过 `app.public_path` 等配置切换到程序外部，见 [静态目录与预热](md/static-directory.md)。

## 配置文件如何分工

| 配置 | 职责 |
| --- | --- |
| `config/app.php` | 默认应用、域名、APP 绑定以及框架选项 |
| `config/worker.php` / `swoole.php` | 主服务的监听和运行参数 |
| `config/process.php` | 独立 APP 组或普通自定义进程 |
| `config/bootstrap.php` | 在所属 Worker 启动时初始化数据库、缓存、Session 支持类 |
| `config/route.php` | 启用后生效的显式路由 |
| `config/db.php`、`cache.php`、`session.php` | 各自的驱动和连接选项 |
| `.env` | 覆盖配置 PHP 中通过 `rcEnv()` 读取的值 |

继续阅读 [框架架构](md/concepts/architecture.md) 和 [请求生命周期](md/concepts/lifecycle.md)。旧版分离框架的目录仅用于[迁移参考](md/legacy.md)，不再作为新项目模板。
