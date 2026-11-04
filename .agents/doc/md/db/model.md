# 模型

rcmaker 支持 `thinkORM` 和 `laravelORM(Eloquent ORM)`。每个数据库表都可以对应一个模型类，通过模型完成查询、写入、关联等操作。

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





