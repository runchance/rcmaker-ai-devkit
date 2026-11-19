# 数据库配置

## 数据库配置文件

数据库配置文件为 `./config/db.php`，具体连接参数通常通过 `./.env` 覆盖。

新项目由初始化器创建最小 `.env`，`.env.example` 仅供查阅和按需摘取配置；默认选择内置 Medoo + SQLite，不需要数据库服务器。SQLite 默认文件为 `phar_path() . '/data/database/rcmaker.sqlite'`，父目录自动创建；已有外部 `RCMAKER.db` 优先保留，显式 `sqlite.database` 优先于默认路径。`data/` 是持久数据，不随清理 `runtime/` 删除，二进制默认也不把它打包进去。下面的多驱动配置用于按需切换，不表示所有数据库都需要安装。

> **重要：**
> Windows 开发可以使用 SQLite，Linux 生产可以切换到 MySQL 或 PostgreSQL。连接和驱动只在 `.env`、`config/db.php` 与 bootstrap 中配置，业务代码不要写死 DSN、驱动名或连接地址。查询优先使用 AutoForm、SDB 等框架能力；确需厂商专用 SQL 时应隔离差异，并在实际生产数据库上验证锁、事务、排序、大小写与类型转换行为。

> **先确认 PHP 驱动：** SQLite、MySQL、PostgreSQL 的 PDO 连接分别需要对应驱动，可用 `PDO::getAvailableDrivers()` 检查。`pgsql` 扩展不能代替 `pdo_pgsql`。二进制使用目标 Micro 自带的扩展，构建机启用的扩展不会自动打进程序；部署前也要在目标程序中验证。

> 官网 2026-11-05 的 Linux x86_64 CLI / Micro 已实测具备 `pdo_pgsql`，框架 SDB、自动表单、事务及加密二进制的 PostgreSQL 访问通过。不要把旧运行时缺少该驱动的结论用于新版；使用其他平台或旧缓存时仍先检查。[运行时验证范围](md/install.md#按功能检查扩展)。

<details>
<summary>展开：多驱动配置结构（按需参考，不必全部启用）</summary>

```php
<?php
return [
  //默认框架
   'default_frame' => rcEnv('db.default_frame','medoo'),
  //默认数据库驱动
  'default' => rcEnv('db.default','mysql'),
  //数据库驱动列表
  'driver' => [
     'mysql' => [
        'host' => rcEnv('mysql.host','127.0.0.1'),
        'port' => rcEnv('mysql.port','3306'),
        'database' => rcEnv('mysql.database','test'),
        'username' => rcEnv('mysql.username',''),
        'password' => rcEnv('mysql.password',''),
        'charset' => rcEnv('mysql.charset',''),
        'prefix' => rcEnv('mysql.prefix',''),
        'options' => rcEnv('mysql.options',[]),
        
        
     ],
     'sqlite'=>[
        'database' => rcEnv('sqlite.database', is_file(phar_path().'/RCMAKER.db')
            ? phar_path().'/RCMAKER.db' : phar_path().'/data/database/rcmaker.sqlite'),
        'prefix' => rcEnv('sqlite.prefix',''),
        'username' => rcEnv('sqlite.username',''),
        'password'=>rcEnv('sqlite.password',''),
        'options' => rcEnv('sqlite.options',[])
     ],
     'pgsql'=>[
        'host' => rcEnv('pgsql.host','127.0.0.1'),
        'port' => rcEnv('pgsql.port','5432'),
        'database' => rcEnv('pgsql.database',''),
        'username' => rcEnv('pgsql.username',''),
        'password' => rcEnv('pgsql.password',''),
        'prefix' => rcEnv('pgsql.prefix',''),
        'options' => rcEnv('pgsql.options',[])
     ],
      'mongodb' => [
        'host' => rcEnv('mongodb.host','127.0.0.1'),
        'port' =>  rcEnv('mongodb.port','27017'),
        'database' => rcEnv('mongodb.database','test'),
        'username' => rcEnv('mongodb.username',''),
        'password' => rcEnv('mongodb.password',''),
        'prefix' => rcEnv('mongodb.prefix',''),
        'options' => rcEnv('mongodb.options',[])
      ],
     'sqlsrv'=>[
        'host' => rcEnv('sqlsrv.host','localhost'),
        'port' => rcEnv('sqlsrv.port','1433'),
        'database' => rcEnv('sqlsrv.database',''),
        'username' => rcEnv('sqlsrv.username',''),
        'password' => rcEnv('sqlsrv.password',''),
        'prefix' => rcEnv('sqlsrv.prefix',''),
        'options' => rcEnv('sqlsrv.options',[])
        
     ],
     'oracle'=>[
        'host' => rcEnv('oracle.host','localhost'),
        'port' => rcEnv('oracle.port','1521'),
        'database' => rcEnv('oracle.database',''),
        'username' => rcEnv('oracle.username',''),
        'password' => rcEnv('oracle.password',''),
        'charset' => rcEnv('oracle.charset','utf8'),
        'prefix' => rcEnv('oracle.prefix',''),
        'options' => rcEnv('oracle.options',[])
        
     ],
     'sybase'=>[
        'host' => rcEnv('sybase.host','localhost'),
        'port' => rcEnv('sybase.port','5000'),
        'database' => rcEnv('sybase.database',''),
        'username' => rcEnv('sybase.username',''),
        'password' => rcEnv('sybase.password',''),
        'charset' => rcEnv('sybase.charset','utf8'),
        'prefix' => rcEnv('sybase.prefix',''),
        'options' => rcEnv('sybase.options',[])
     ],
  ]
];
?>
```

</details>


默认数据库框架应与实际加载的数据库支持类保持一致。当前可直接使用的数据库框架是 `medoo`、`think`、`laravel`，默认值建议使用 `medoo`。

如果只修改了 `db.default_frame`，但没有在 `bootstrap.load[]` 或进程 `bootstrap` 中加载对应数据库支持类，调用 `DB()` 或 `SDB()` 时仍然会报错。

如果同时加载多个数据库框架，`db.default` 也要注意兼容范围。例如：

- `mongodb` 不能作为 `medoo` 的默认驱动
- `sybase` 不能作为 `thinkORM` 或 `laravelORM` 的默认驱动

例如修改 `mysql` 的配置，编辑 `./.env` 文件如下：

```text
[db]

;默认框架, 支持 medoo,think,laravel
default_frame = medoo
;默认数据库驱动
default = mysql

[mysql]
host = localhost
port = 3306
database = test
username = test
password = 'replace-with-your-password'
charset = utf8mb4
prefix = ''
```


## 选择需要的数据库框架并启动载入

例如需要 `medoo` 和 `thinkORM` 支持库，修改 `./.env` 文件如下：

```text
[bootstrap]

load[] = RC\Helper\Db\Medoo
load[] = RC\Helper\Db\Think
```

> 这段示例仅适用于确实需要两个引擎的项目；默认 Medoo 不必额外安装。ThinkORM 先执行 `composer require "topthink/think-orm:^4.0.51"`，再启用支持类。只改 `load[]` 不会自动安装可选包。

Illuminate 先执行 `composer require illuminate/database:13.40.0`。只有需要原生模型事件、原生分页时，才分别安装同版 `illuminate/events:13.40.0`、`illuminate/pagination:13.40.0`；SDB 分页不需要额外分页包。MongoDB 使用 `ext-mongodb` 与 `mongodb/laravel-mongodb:5.12.0`，不是旧 Jenssegers 包。完整说明见[支持库](md/db/frame.md)。

```text
[bootstrap]
load[] = RC\Helper\Db\Laravel
```


至此数据库配置完成。如果需要配置 `sqlite`、`sqlsrv` 或其他数据库，请参照 `mysql` 的配置方式修改 `./.env`。

### 连接选项

`options` 的结构取决于底层引擎，不要保留空的 `options[] =`，也不能把所有参数都当成 PDO 选项。复杂嵌套结构直接在 `config/db.php` 对应连接中配置：

```php
// Medoo 的 driver.mysql.options 示例；合并进现有连接，不替换账号等配置。
'options' => [
    'option' => [
        \PDO::ATTR_TIMEOUT => 5,
    ],
    'command' => [
        "SET SESSION time_zone = '+00:00'",
    ],
],
```

上例的 `command` 是受信代码中的 **SQL 数组**，不是单个字符串；它会修改连接时区，只在业务确需 UTC 时设置，不是默认必需项。ThinkORM 的 PDO 选项放在 `options.params`，Illuminate 可使用 `options.option` 等原生映射，不应直接复制 Medoo 的 `command`。驱动专用常量要先检查扩展，避免 Windows SQLite 开发时加载不到生产驱动就报错。

## 自定义进程载入数据库框架

普通自定义进程使用数据库时，需要在其 `bootstrap` 中声明支持类。`type=app` 独立 APP 进程默认继承主 APP 的 bootstrap；只有显式覆盖时才需要完整保留所需组件。例如需要 `medoo` 和 `thinkORM` 支持库时，可修改 `./config/process.php`：
```php
return [
	'RC_HTTP'  => [
        'handler'  => support\process\Http::class,
        'reusePort' => true,
        'listen' => 'http://0.0.0.0:8681',
        'ssl'=>false,
        //上下文传递
        'context' => [
            'ssl'=>[
                'local_cert' =>'/YourPath/server.crt',
                'local_pk' => '/YourPath/server.key',
                'verify_peer'  => false,
                'allow_self_signed' => true

            ] 
        ],
        'count'  => 8,
        'bootstrap'=>[
            RC\Helper\Db\Medoo::class, //载入 medoo
            RC\Helper\Db\Think::class, //载入 thinkORM
        ]
    ]
];
```

   这样在自定义进程的请求或任务回调中即可使用自动表单 / SDB，确需底层能力再用 `DB()`。在工作子进程中首次访问数据库，不要在配置、进程构造函数或主进程预热阶段打开连接，也不要手工调用支持类 `start()`。参看 [支持库与用法](md/db/frame.md) 或 [统一语法查询库](md/db/sdb.md)。
