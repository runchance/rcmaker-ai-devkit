# 项目目录

`runchance/rcmaker-php` 在首次初始化时生成一个最小可运行项目。入口、业务代码、配置和资源由当前项目维护；框架依赖由 Composer 管理，升级时不会自动覆盖项目文件。

## 新项目的初始结构

```text
my-app/
├── apps/
│   ├── index/controller/index.php  默认控制器
│   └── functions.php               项目公共函数
├── config/                         应用与组件配置
├── public/index.php                FPM / PHP-MOD 入口
├── support/middleware/             中间件
├── view/                           视图模板
├── vendor/runchance/rcmaker-php/   框架包
├── index.php                       统一应用入口
├── composer.json                   Composer 配置
├── .env                            最小启动选项
├── .env.example                    完整选项参考
└── windows.bat                     Windows 入口
```

`data/`、`runtime/` 与 `build/` 在用到时创建。`windows.bat` 随 Windows 项目初始化生成。打包和交付使用 `php index.php interact`。

## 在 apps 下建立应用

以订单应用为例。应用名用简短的小写单词，例如 `orders`。默认命名空间从 `app\` 开始，`app\orders\model\OrderSummary` 对应 `apps/orders/model/OrderSummary.php`。目录、文件名和类名的大小写在 Linux 上也要一致。

1. 在 `config/app.php` 的 `app` 数组登记 `'orders' => []`，保留已有项。已有默认应用也写在列表里，确保 `default_app` 指向有效应用。
2. 如果使用自动路由，沿用模板的小写控制器文件和类名，从 `apps/orders/controller/index.php` 开始。为新页面使用显式路由时，在 `config/route.php` 中注册完整控制器类名并开启该应用的 `with_custom_route`。
3. 需要独立监听端口或进程数时，在 `config/process.php` 声明 `type => 'app'` 的进程组，并在应用配置中设置 `bind_process`。未绑定的应用由主 APP 处理。

例如，在默认主服务上用自动路由访问 `/orders/` 时，`apps/orders/controller/index.php` 可先写成：

```php
<?php

namespace app\orders\controller;

class index
{
    public function index($req)
    {
        return $req->json(['application' => 'orders']);
    }
}
```

完整的路由规则见 [多应用](md/apps.md) 和 [路由](md/route.md)。

| 文件位置 | 职责 |
| --- | --- |
| `apps/orders/controller/` | 读取并校验请求、检查权限、调用业务逻辑、返回响应。 |
| `apps/orders/model/` | 订单应用自己的业务函数、业务类、查询对象和 ORM 模型。 |
| `apps/orders/bootstrap/` | 订单应用所属进程组需要的启动类。 |
| `apps/orders/database/` | 订单表的迁移器、种子等代码。 |
| `apps/orders/http/` | 订单应用自己的 HTTP 适配和响应组装。 |
| `apps/functions.php` | 已由 `config/autoload.php` 加载的项目级无状态小函数。 |
| `public/` | 可以对外提供的静态资源。每个静态应用可配置自己的 `document_root`。 |
| `view/` | 服务端模板，按应用或页面组织。 |

按需求创建相应目录。新建 PHP 类时，一个文件放一个主要类，命名空间跟随目录。无自动路由命名要求的类用 PascalCase，例如 `OrderSummary.php`。Composer 已有 `app\` 和 `support\` 的 PSR-4 映射时，普通新增类可直接加载。修改映射或使用权威 classmap 的部署时重新执行 `composer dump-autoload`。

## support 下的公共代码

多个应用或独立进程共用的类放在 `support/`，命名空间以 `support\` 开头。所有中间件也统一放在这里，其作用范围由配置决定。

| 子目录 | 放什么 | 如何生效 |
| --- | --- | --- |
| `support/middleware/` | 认证、限流、日志等中间件 | 在 `config/middleware.php` 或显式路由中登记。 |
| `support/process/` | 定时任务、TCP、WebSocket 等独立进程的处理类 | 在 `config/process.php` 的 `handler` 指定完整类名。 |
| `support/exception/` | 自定义异常处理器 | 在 `config/exception.php` 绑定到应用或全局。 |
| `support/queue/` | 可共用的队列消费者 | 在 `config/queue.php` 的消费进程指定 `consumer_dir`。应用专用消费者可放在 `apps/<app>/model/queue/`。 |
| `support/model/` | 被多个应用共用的业务函数、类和 ORM 模型 | 类通过 Composer 加载，函数文件登记到 `autoload`。例子见 [模型](md/db/model.md)。 |
| `support/service/` | 可复用的产品业务流程 | 由控制器、模型或进程传入明确的参数后调用。 |
| `support/bootstrap/` | 全项目或多个进程需要的启动类 | 加到全局或相关进程的 bootstrap 配置。 |
| `support/database/` | 共用迁移器或数据库基础设施代码 | 由项目迁移入口显式调用。 |
| `support/http/`、`support/security/` | 跨应用的 HTTP 适配和安全策略 | 由实际调用方显式引用。 |

项目模板会创建 `support/middleware/`。其余子目录按需建立，目录名本身没有自动启动作用。应用绑定进程组后，完善的是监听和启动配置，业务代码仍留在 `apps/<app>/`。

## 持久数据与运行状态

`phar_path()` 在源码项目中指向项目根目录，在独立程序中指向交付目录。macOS Desktop 从 `.app` 启动时也返回应用包所在的外层目录。持久文件用 `phar_path()`，运行日志用 `runtime_path()`：

```php
$databaseDirectory = phar_path() . '/data/database';
$documentDirectory = phar_path() . '/data/docs';
$logDirectory = runtime_path() . '/logs';
```

| 位置 | 放什么 |
| --- | --- |
| `data/database/` | SQLite 与其 `-wal`、`-shm` 等伴随文件，作为持久数据备份。 |
| `data/uploads/`、`data/docs/` | 上传文件、业务资料和开发说明。需鉴权的文件通过应用接口提供。 |
| `data/tests/` | 新建的 PHP 测试、用例夹具和诊断脚本。可用 `php data/tests/<文件名>.php` 运行。 |
| `data/scripts/`、`data/sql/`、`data/generated/` | 开发辅助脚本、临时 SQL 和生成结果。 |
| `runtime/logs/` | 应用日志和 Desktop 启动错误。按部署要求轮转、归档。 |
| `runtime/` | 还可放文件会话、PID、临时状态与可重建缓存。清理前先检查进程及会话影响。 |
| `build/` | 程序与构建缓存。默认打包排除开发目录和外部数据目录，需要保留的业务数据随部署单独备份和迁移。 |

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
| `config/desktop.php` | 桌面首页和窗口选项，见 [打包桌面应用](md/desktop.md)。 |
| `.env` | 覆盖配置 PHP 中通过 `rcEnv()` 读取的值 |

继续阅读 [框架架构](md/concepts/architecture.md) 和 [请求生命周期](md/concepts/lifecycle.md)。旧版分离框架的目录仅用于[迁移参考](md/legacy.md)，不再作为新项目模板。
