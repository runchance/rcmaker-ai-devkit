# 模型

`model/` 放应用的业务逻辑。按实际需要，可以写独立函数、普通 PHP 类、查询对象或 ORM 模型。用到表关系时，rcmaker 支持 ThinkORM 和 Eloquent。只做简单读写的业务可以直接用 [SDB](md/db/sdb.md)。

## 应用自己的模型与公共模型

| 使用范围 | 文件与命名空间 | 调用方式 |
| --- | --- | --- |
| 订单应用专用 | `apps/orders/model/OrderSummary.php` → `app\orders\model\OrderSummary` | 控制器可以用 `model($req, 'OrderSummary')`。框架从当前请求的应用定位短名。 |
| 多个应用共用 | `support/model/CustomerLookup.php` → `support\model\CustomerLookup` | 使用 Composer 加载完整类名。普通类用 `new CustomerLookup()`，ORM 类按所属 ORM 调用。 |
| 业务函数 | `apps/orders/model/pricing.php` 或 `support/model/sku.php` | 在所需的启动配置中加载文件，再通过 `use function` 引用。 |

```php
use support\model\CustomerLookup;

$orderSummary = model($req, 'OrderSummary'); // 当前请求属于 orders 时
$customerLookup = new CustomerLookup();
```

`M()` 是 `model()` 的简写。可以传第三个参数指定应用，如 `model($req, 'OrderSummary', 'orders')`。若传完整类名，框架先通过 Composer 查找并创建实例。没有 HTTP 请求的进程或命令使用完整类名构造实例，避免依赖当前应用推断。公共模型使用完整类名，应用专用类可以通过明确的参数供所属后台进程调用。

只有一个应用使用的模型保留在该应用。后台和前台实际共用同一份客户查询时，可放到 `support/model/`。同一份表定义可以共用，权限范围、当前用户、租户和需要关心的业务字段通过方法参数明确传入。把当前请求、查询构造器或事务交给调用链持有，实例随请求或任务释放。

### 在 model 下写函数

只有订单应用用到的计价函数写在 `apps/orders/model/pricing.php`。调用时传入已验证的单价分值和数量：

```php
<?php

namespace app\orders\model;

function lineTotal(int $unitCents, int $quantity): int
{
    return $unitCents * $quantity;
}
```

多个应用共用的 SKU 函数写在 `support/model/sku.php`：

```php
<?php

namespace support\model;

function normalizeSku(string $sku): string
{
    return strtoupper(trim($sku));
}
```

把两个文件的路径合并到 `config/autoload.php` 的返回列表，保留已有项。

```php
<?php

return [
    BASE_PATH . '/apps/functions.php',
    BASE_PATH . '/apps/orders/model/pricing.php',
    BASE_PATH . '/support/model/sku.php',
];
```

只供独立 APP 组使用的函数也可在该组的 `autoload` 中登记。使用 `use function app\orders\model\lineTotal;` 或 `use function support\model\normalizeSku;` 引入所需函数。PSR-4 负责加载类，函数文件由 `autoload` 显式加载。函数文件顶层只声明函数，读取数据库、处理请求或提交事务由调用方触发。

## 使用 ORM

ThinkORM 需要先通过 Composer 安装 4.x 稳定版：

```bash
composer require "topthink/think-orm:^4.0.51"
```

按需选择一种 ORM，通过 `./.env` 的 `[bootstrap]` 配置，或在 `config/bootstrap.php` 原有列表中加入对应支持类。保留项目已有的 Session 等初始化项，不要为了启用 ORM 清空整个列表。

```
[bootstrap]
load[] = RC\Session
load[] = RC\Helper\Db\Think
```

```
[bootstrap]
load[] = RC\Session
load[] = RC\Helper\Db\Laravel
```

如果使用 `RC\Helper\Db\Laravel`，需要先安装 `illuminate/database`。

```bash
composer require illuminate/database:13.40.0
```

如果需要 MongoDB，先在实际运行项目的 PHP 中启用 `ext-mongodb`，再安装官方集成包；不再使用旧 `jenssegers/mongodb`。文档模型继承 `RC\Model\MongoDB`，仍使用同一个 Laravel bootstrap，不手动创建客户端或注册 Laravel ServiceProvider。[官方安装说明](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/get-started/)

```bash
composer require mongodb/laravel-mongodb:5.12.0
```

并且需要在 `./.env` 的 `[db]` 下正确配置相应数据库。

> Eloquent ORM 要支持模型观察者，还需要额外安装 `illuminate/events`

```bash
composer require illuminate/events:13.40.0
```

> ThinkORM 和 Eloquent 的模型环境均由框架 bootstrap 初始化。控制器和模型不需要先调用 `DB('think')` 或 `DB('laravel')`；连接在实际需要时建立。参见 [数据库支持层](md/db/frame.md)。

> 模型只定义和执行应用业务，不调用 `Medoo::start()`、`Think::start()`、`Laravel::start()`，也不自行创建 Capsule、设置全局 resolver 或重新启动 ORM。配置缺失应修正 bootstrap，而不是在业务代码中补初始化。

ThinkORM 4.x 已重构模型层，旧项目应按 [上游升级说明](https://github.com/top-think/think-orm/tree/v4.0.51) 检查自定义模型；常用的 `RC\Model\Think` 入口保留。旧内部命名空间 `RC\Helper\Db\think\...` 应改为上游 `think\...`，仅旧 `Model`、`facade\Db`、`db\Raw` 类名保留兼容入口。Eloquent 用法参见 [官方文档](https://laravel.com/framework/docs/13.x/eloquent)。已锁定 Illuminate 13.39.0 的项目可继续使用，相关包应采用同一已验证版本。

## `thinkORM` 模型示例

1、新建模型文件 `./apps/index/model/user.php`

```php
<?php
namespace app\index\model;
use RC\Model\Think as ThinkModel;

class user extends ThinkModel
{
    /** 指定表、主键及时间戳行为；模型初始化由框架完成。 */
    protected function getOptions(): array
    {
        return ['table' => 'users', 'pk' => 'id', 'autoWriteTimestamp' => false];
    }

    /** 获取当前用户的日志。 */
    public function log()
    {
        return $this->hasOne('app\index\model\log', 'user_id');
    }
}
?>
```

> 如果当前模型使用 `thinkORM`，就继承 `RC\Model\Think`；如果使用 `Eloquent ORM`，就继承 `RC\Model\Laravel`。上面这个示例采用的是 `thinkORM`，所以只保留 `thinkORM` 相关属性。

2、新建模型文件 `./apps/index/model/log.php`

```php
<?php
namespace app\index\model;
use RC\Model\Think as ThinkModel;

class log extends ThinkModel
{
    /** 指定日志表，不自动写入时间戳字段。 */
    protected function getOptions(): array
    {
        return ['table' => 'log', 'pk' => 'id', 'autoWriteTimestamp' => false];
    }

    /** 获取日志对应的用户。 */
    public function user()
    {
        return $this->belongsTo('app\index\model\user', 'user_id', 'id');
    }
}
?>
```

> 至此就完成了模型 `user` 和 `log` 的关联。

如果改用 Eloquent，两个模型都应继承 `RC\Model\Laravel`，并按 Eloquent 规范定义属性和关系，不能只替换父类。下面仅展示 `user` 的基本配置，不包含前面的关联关系：

```php
<?php
namespace app\index\model;
use RC\Model\Laravel as LaravelModel;

class user extends LaravelModel
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    public $timestamps = false;
}
?>
```

3、控制器中调用模型 `./apps/index/controller/test.php`

```php
<?php
namespace app\index\controller;
use app\index\model\user;

class test{
	public function index($req)
    {
        $userinfo = user::find(1); // 获取 ID 为 1 的 user 表数据
        $log = $userinfo?->log; // 先处理用户不存在的情况，避免对 null 取属性
        return $req->json($log);
    }
}
?>
```

你也可以用助手函数调用模型。

```php
<?php
namespace app\index\controller;

class test{
	public function index($req)
    {
		$User = $req->M('user');
        $userinfo = $User::find(1); // 获取 ID 为 1 的 user 表数据
        $log = $userinfo?->log;
        return $req->json($log);
    }
}
?>
```

模型默认放在 `apps/{app}/model/`；`$req->M('user')` 按当前应用取得新模型实例，不会重新初始化数据库。自定义 `app.apps_path` 时，模型助手与控制器使用同一个配置根目录；Linux 本机目录中的字面反斜杠不是路径分隔符，不应自行替换后再加载。

> 普通业务优先使用 SDB 和自动表单。确需模型关联或 ORM 特有功能时再使用模型，不要重复创建数据库管理器或手动启动支持类。





