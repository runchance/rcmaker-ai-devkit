# 支持库及用法

rcmaker 支持 `medoo`、`thinkORM`、`laravelORM` 作为数据库独立组件使用。

默认只启用内置 Medoo 即可独立运行，ThinkORM 与 Illuminate 按需安装。使用前，在 `./.env` 的 `[bootstrap]` 下保留需要的支持类；下面列出可选项，不要求三项全部开启：

```text
load[] = RC\Helper\Db\Medoo
load[] = RC\Helper\Db\Think
load[] = RC\Helper\Db\Laravel
```

如果没有加载对应支持类，调用 `DB()` 或 `database()` 时会直接报错。

> **配置支持类，不要在业务中手动启动。** 框架会在所属进程的 bootstrap 阶段调用支持类的 `start()`。模型、控制器、任务及应用自己的 bootstrap 不应调用 `Medoo::start()`、`Think::start()` 或 `Laravel::start()`，也不要封装成 `ensureDatabase()` 兜底。遇到“支持类未加载”时，检查实际生效的 bootstrap 配置、进程归属及加载顺序，再重启对应进程；建表、迁移和种子数据则是另一类应用职责。

如果你启用了 `RC\Helper\Db\Laravel`，但没有安装 `illuminate/database`，启动阶段也会直接报错，而不是静默跳过。

开启 `RC\Helper\Db\Laravel` 需要先安装当前适配的稳定版本：

```bash
composer require illuminate/database:13.40.0
```

已验证的 13.39.0 仍受支持，已有项目不必仅因升级框架而强制更新。新安装推荐 13.40.0，相关 Illuminate 组件建议使用同一已验证版本。

SQL 项目可以只安装 `illuminate/database`；需要模型事件、观察者时再安装同版本的 `illuminate/events`。仅加载模型/连接类不会初始化数据库，真正的管理器、模型解析器和可选事件仍由框架 bootstrap 配置。不要因为类能加载，就在业务中另建 Capsule 或手动启动 ORM；数据库包缺失时会给出明确安装提示，不会自动下载或换用其他引擎。

只有使用 MongoDB 时才需启用 `ext-mongodb`，并额外安装以下组件。旧 `jenssegers/mongodb` 包及命名空间不再使用，SQL 项目不需要安装它：

```bash
composer require mongodb/laravel-mongodb:5.12.0
```

并且 `./.env` 的 `[db]` 下要正确配置对应数据库。


如何在应用中使用并切换支持库，使用助手函数 `database()` 或者 `DB()` 示例如下。

### medoo

当前内置版本为 **2.6.1 稳定版**，原版源码与 RCMAKER 适配层分开维护。常规业务使用 [SDB](md/db/sdb.md) 或 [自动表单](md/module/autoform.md)；需要 Medoo 特有能力时，通过框架已经初始化的连接调用。

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = DB(); //默认不填参数则使用 db.default_frame 当前配置的数据库框架
        $user = $db->get('user','*',['id'=>1]);
        return $req->json($user);
    }
}
?>
```

更多 `medoo` 的用法请参考 [Medoo 官方文档](https://medoo.in/doc)。旧版 1.x 文档与当前接口有差异，不要混用。

连接参数放在 `config/db.php` 对应驱动配置中；Medoo 专有选项可以放入该驱动的 `options`，如 `socket`、`collation`、`option`。SDB/AutoForm 使用异常模式捕获数据库失败，不将失败查询当作空结果。空字符串 `charset` 表示未指定，保留数据库默认设置。

### thinkORM

ThinkORM 改为按需安装，框架不再内嵌旧版源码。使用 **4.x 稳定版**，安装后启用 `RC\Helper\Db\Think` 并重启进程：

```bash
composer require "topthink/think-orm:^4.0.51"
```

未安装却启用支持类时，启动会提示安装命令。数据库初始化仍由框架完成，模型和业务代码不要调用 `Think::start()`。

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = DB('think'); // 使用 thinkORM
        $user = $db::table('user')->where('id',1)->find();
        return $req->json($user);
    }
}
?>
```

> **旧调用继续使用：** `DB('think')` 和 `database('think')` 默认返回绑定连接组的类名，`$db::table()` 不需要改写。不同驱动、不同连接编号使用独立绑定，不通过切换全局默认库来模拟隔离；`SDB()` 仍直接操作原生连接，不增加查询代理。

```php
$primary = DB('think');
$separate = DB('think', null, 2); // 同一配置的另一个连接，可独立管理事务
$native = DB('think', native: true); // 确需原生对象时使用 ->table()，SDB()->native() 也可取得它
```

`$separate::instance()` 仍是 ThinkORM 管理器，默认查询与 `connect()` 绑定到该组；`setConfig()` 只修改该管理器的配置，不改其他组或模型的默认库。日志、SQL监听、查询缓存服务与事件仍复用上游管理器，不是每组各复制一套。显式 `connect(force: true)` 更新该组以后取得的原生对象并保留既有心跳；不要在事务或活动游标中强制换连接，已持有的原生对象也不会被自动替换。

支持 `options` 中的上游连接参数，如 `params`、`schema_cache_path`、读写分离等；RCMAKER 的 `host` / `port` 会映射为 `hostname` / `hostport`。新参数不再受旧白名单限制。PostgreSQL 的批量写入与触发器下主键获取由适配层处理，上游源码保持不变。

模型继续继承 `RC\Model\Think`，新增的实体模型、选项配置、关联与游标查询等使用上游 4.x 接口。参见 [模型](md/db/model.md) 和 [ThinkORM 官方说明](https://github.com/top-think/think-orm/tree/v4.0.51)。

### laravelORM

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = DB('laravel'); // 使用 laravelORM
        $user = $db::table('user')->where('id',1)->first();
        return $req->json($user);
    }
}
?>
```

`DB('laravel')` 默认保留旧 Capsule 对象和 `$db::table()`；实例写法 `$db->table()` 也有效。确需原生连接或类型检查时，用 `DB('laravel', native: true)`。不同连接编号使用独立绑定，不切换全局默认库；SDB 直接使用原生连接，不经过兼容层。常用业务继续使用 SDB / 自动表单，不自行创建 Capsule 或重新启动 ORM。原生模型事件需另装同版 `illuminate/events:13.40.0`，原生分页需 `illuminate/pagination:13.40.0`，SDB 自己的分页不需要后者。

更多原生查询用法参考 [Illuminate 13.x 数据库文档](https://laravel.com/docs/13.x/database)。RCMAKER 只集成独立组件，不是完整 Laravel 应用，Artisan、服务提供者和 Laravel 项目目录不能直接照搬。


## 如何切换数据库

`medoo` 支持 `mysql`,`sqlite`,`pgsql`,`sqlsrv`,`oracle`,`sybase`

`thinkORM` 支持 `mysql`,`sqlite`,`pgsql`,`sqlsrv`,`mongodb`,`oracle`

`LaravelORM` 支持配置 `mysql`、`mariadb`、`sqlite`、`pgsql`、`sqlsrv`、`mongodb`、`oracle`。MongoDB 需上述可选组件；Oracle 还需兼容的驱动与连接扩展，不是安装 Illuminate 后立即可用。

`DB()` 的第一个参数用于选择数据库框架，第二个参数用于选择数据库驱动。不填写第二个参数时，默认使用 `db.default` 配置的数据库类型。

如果同时加载了多个数据库框架，建议把 `db.default` 设为这些框架都支持的数据库类型。例如 `mongodb` 不适用于 `medoo`，`sybase` 不适用于 `thinkORM` 和 `laravelORM`。

示例如下。

修改 `./.env`，新增 sqlite 的配置：

```TEXT
[sqlite]
;路径为你的实际路径
database = '/home/ubuntu/rcmaker/sqlite.db'
username = ''
password = ''
prefix = ''
```

```php
<?php
namespace app\index\controller;

class index{
    public function index($req)
    {
        $db = DB('medoo','sqlite'); // 使用 medoo 连接 sqlite
        $user = $db->get('user','*',['id'=>1]);
        return $req->json($user);
    }
}
?>
```

各驱动都需要相应 PHP 扩展和可访问的数据库服务，不表示默认项目已启用它们。Medoo 的 Sybase 还需自行在 `config/db.php` 增加 `driver.sybase` 配置及 `pdo_dblib` 等环境；不要仅添加 `.env` 段就认为配置项一定会被读取。
