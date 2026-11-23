# 项目目录与文件约定

新建应用、模型、公共函数、进程或测试时查本页。文件归属按实际调用方决定。先看同目录的类、已有配置和 Composer 映射。维护既有项目时沿用其命名和入口，需要搬迁时另行处理。

## 创建应用

1. 选一个小写、含义明确的应用名，如 `orders`。在 `config/app.php` 的 `app` 数组登记，保留已有应用和有效的 `default_app`。命名空间默认用 `app\`，路径用 `apps/`。
2. 自动路由从 `apps/orders/controller/index.php` 起步，类名为 `app\orders\controller\index`。显式路由在 `config/route.php` 引用完整类名并开启 `with_custom_route`。嵌套应用沿用项目已经使用的路径和命名空间映射。
3. 需要独立端口、进程数或重启时，给应用设置 `bind_process`，在 `config/process.php` 中用同名键声明 `type => 'app'` 和 `listen`。绑定后，主 APP 端口不处理该应用。一个 APP 组内可放多个应用，注意该组的默认应用与配置继承。
4. 静态应用设置 `document_root`、`enable_static_file` 和 `index_default`，纯静态页面才设 `static_only`。有 API 的应用保留动态路由。需要交付成桌面程序时，继续读 [桌面打包](../../../doc/md/desktop.md)。

[项目目录手册](../../../doc/md/directory.md) 有可直接使用的 `/orders/` 控制器示例。

| 位置 | 内容 |
| --- | --- |
| `apps/<app>/controller/` | HTTP 输入、验证、鉴权、业务调用和响应编排。 |
| `apps/<app>/model/` | 应用专用函数、业务类、查询和 ORM 模型。 |
| `apps/<app>/bootstrap/` | 应用所属进程组的启动类，在使用方的配置登记。 |
| `apps/<app>/database/` | 该应用的迁移器和种子代码。 |
| `apps/<app>/http/` | 该应用的 HTTP 适配、业务请求或响应组装。 |
| `apps/functions.php` | 项目级无状态小函数。模板已将其加入 `config/autoload.php`。 |
| `config/` | 端口、应用绑定、鉴权、路由、组件和窗口选项。 |
| `public/`、`view/` | 静态资源和服务端模板。静态应用也可配置项目内自己的根目录。 |

普通类按一文件一主要类组织。目录、文件、类名及完整引用的大小写一致，类文件优先用 PascalCase，自动路由控制器按项目的路由命名。默认 PSR-4 将 `app\` 映射到 `apps/`、`support\` 映射到 `support/`。普通类新增后可直接加载，改映射或使用权威 classmap 时重建 Composer autoload。按用到的职责创建子目录。

新建文件前先查有没有同一职责的实现。真正跨项目内各应用的短小函数可以放 `apps/functions.php`，必要时拆成 `apps/<业务>_functions.php` 并加入全局加载列表。多个依赖协作、显式事务或完整业务流程可以用已有的服务类承载，`index.php` 保持为项目入口。

## 业务函数与模型

| 要写的逻辑 | 应用专属 | 多个应用共用 |
| --- | --- | --- |
| 无状态业务函数 | `apps/orders/model/pricing.php`，`app\orders\model` | `support/model/sku.php`，`support\model` |
| 普通业务类、查询类 | `apps/orders/model/OrderSummary.php` | `support/model/CustomerLookup.php` |
| ORM 实体与关系 | `apps/<app>/model/<Name>.php` | 到多个应用共用同一表模型时才移入 `support/model/` |

函数放在按业务命名的 PHP 文件里，声明对应命名空间，用 `use function` 引用。主 APP、FPM 或多应用共用的函数在 `config/autoload.php` 登记。只供一个独立 APP 组或自定义进程使用时，可登记到该进程的 `autoload`。保留已有条目。PSR-4 加载类，独立函数需登记文件。新增函数文件的顶层只声明符号，数据库访问和生产动作由调用方触发。

例如，在 `apps/orders/model/pricing.php` 定义 `app\orders\model\lineTotal()`，把下面这项合并到加载列表：

```php
BASE_PATH . '/apps/orders/model/pricing.php',
```

共享的 `support\model\normalizeSku()` 同理登记 `BASE_PATH . '/support/model/sku.php'`。调用形式：

```php
use function app\orders\model\lineTotal;
use function support\model\normalizeSku;

$total = lineTotal($unitCents, $quantity);
$sku = normalizeSku($rawSku);
```

[模型手册](../../../doc/md/db/model.md) 提供上述两个函数和 `config/autoload.php` 的完整示例。

应用控制器可通过 `model($req, 'OrderSummary')` 或 `M($req, 'OrderSummary')` 创建当前应用的类实例。跨应用、后台进程和公共模型优先使用完整类名，通过 `new` 或 `RC\Container::make()` 创建。ORM 实体保留其查询 API。函数通过函数名调用，`model()` 用于类实例。

模型接收经过验证的参数。需要共享客户查询时，把租户、权限范围和业务条件作为参数交给它。用户、Request、Session、可变查询或事务按请求和任务使用。ORM 支持类由框架 bootstrap 初始化，见 [data-access.md](data-access.md)。

## support 子目录

| 位置 | 用途与登记方式 |
| --- | --- |
| `support/middleware/` | 所有中间件实现。按项目、应用、静态资源或显式路由登记，应用专用的实现也放在这里。 |
| `support/process/` | 定时任务、文件监控、协议服务等不属于 HTTP 控制器的进程入口，设置 `config/process.php` 的 `handler`。 |
| `support/exception/` | 自定义异常映射与日志报告，按全局或应用登记到 `config/exception.php`。 |
| `support/model/` | 跨应用共用的业务函数、业务类和 ORM 模型，按上面的方式加载。 |
| `support/queue/` | 多应用共用的消费者，设置 `config/queue.php` 的 `consumer_dir`。应用专用消费者可放在 `apps/<app>/model/queue/`。 |
| `support/bootstrap/` | 多应用或多个进程共用的初始化类。配置到需要它的进程，全局列表只放各应用都需要的项。 |
| `support/database/` | 产品级统一迁移器、种子或数据库基础设施代码，由维护入口或消费方显式调用。 |
| `support/service/` | 多个调用方复用的完整业务流程，例如统一结算。 |
| `support/http/`、`support/security/` | 跨应用的 HTTP 适配或安全策略，按类引用给实际调用方。 |

已有中间件或异常处理入口优先继续使用。新增公共代码前确认实际共享的调用方。一个应用的业务模型可供自己的定时或队列进程使用，进程入口和业务实现分别放在各自目录。公共文件可按稳定业务名称继续分组，如 `support/model/catalog/`。

## 测试、日志和持久数据

| 内容 | 位置与用法 |
| --- | --- |
| 本次新增的 PHP 测试与夹具 | `./data/tests/`，按用例或应用建子目录。用 `php data/tests/<file>.php` 或项目已有 PHP 测试工具运行。测试程序使用隔离的临时数据和实例。 |
| 临时脚本、SQL、内部说明、生成物 | `data/scripts/`、`data/sql/`、`data/docs/`、`data/generated/`。迁移代码仍留在所属 `database/`。 |
| 持久数据库、业务文件、上传 | `phar_path() . '/data'` 下按职责组织，SQLite 放 `data/database/`，与其 WAL 和 SHM 一起处理。 |
| 应用日志、诊断日志 | `runtime_path() . '/logs'`。Desktop 启动日志为 `desktop.log`。 |
| 文件会话、PID、缓存及临时状态 | `runtime/`，清理前检查服务和会话影响。 |
| 二进制和构建缓存 | `build/`。持久数据按部署要求单独交付与备份。 |

源码和资源路径使用 `BASE_PATH`、`public_path()` 或 `view_path()`。部署数据从 `phar_path()` 定位，运行日志从 `runtime_path()` 定位。macOS Desktop 的 `.app` 和 `.bin` 都使用外层交付目录，`data/`、`runtime/` 与成品同级。沿用已有项目明确配置的数据位置，相关迁移需要单独决定。

新建辅助文件时优先用 `data/` 下对应目录。根目录保留项目入口、清单、AI 入口和交接记录 `PROJECT_CONTEXT.md`。历史兼容脚本的维护按任务范围处理。常规应用开发把 Composer 的 `vendor/` 当作依赖；框架本体维护按获准的包和文件范围执行。

用 `data/tests/pricing.php` 检查上面的计价函数时，可以通过项目入口装入函数文件：

```php
<?php

use function app\orders\model\lineTotal;

define('IS_SCRIPT', true);
require dirname(__DIR__, 2) . '/index.php';

if (lineTotal(250, 3) !== 750) {
    throw new RuntimeException('Expected a total of 750 cents.');
}
```

运行 `php data/tests/pricing.php`。脚本入口会运行项目的 bootstrap。测试涉及数据库或外部服务时，使用隔离的测试配置；只测试纯函数时，也可以直接装入对应文件。
