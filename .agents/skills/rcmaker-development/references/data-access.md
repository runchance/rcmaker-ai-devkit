# 数据访问与 CRUD

新业务数据库代码必须复用 rcmaker，并按固定层级选择：

```text
标准 CRUD、单条、列表、分页 -> AutoForm
AutoForm 不适合的普通数据库操作 -> SDB()
AutoForm 和 SDB 都无法合理表达的复杂 SQL -> DB()
```

不得因为写法更熟悉或更短而跳级。生产业务代码禁止 PDO、mysqli、自建连接和自建查询构造器；独立 PHP 测试文件可用原生 PHP 连接核对结果，不允许因此改用 Python 测试。

## 实施前检查

1. 读取 `.agents/doc/md/module/autoform.md`、`.agents/doc/md/db/sdb.md`、`.agents/doc/md/db/frame.md`。
2. 检查 `config/db.php`、`.env`、bootstrap 和相邻控制器。
3. 所有外部输入使用 `validator()`，或写入 AutoForm 的 `data` 规则。
4. 核实表名、索引、字段、事务和当前数据库引擎，不猜参数结构。

普通自定义进程不一定继承主 APP bootstrap；`type=app` 进程组按 APP 规则继承或覆盖配置。配置变化后重启对应进程组。

## 初始化由谁负责

`model/` 也承载业务函数、普通业务类和查询对象。应用专属代码放 `apps/<app>/model/`，多个应用共用的行为放 `support/model/`。模型类按类名调用，独立函数按命名空间引用并显式登记文件。目录和加载例子见 [project-layout.md](project-layout.md)。

- **框架负责支持层注册与连接生命周期。** `RC\Helper\Db\Medoo::start()`、`Think::start()`、`Laravel::start()` 是框架 bootstrap 方法，供框架调用；模型、控制器、公共函数、任务处理器和应用 bootstrap 都不得直接调用，包括 `use ... as ...` 别名或包装后的调用。
- **开发者负责配置，业务负责使用。** 在实际生效的 `.env [bootstrap]` / `config/bootstrap.php` 或普通自定义进程的 `bootstrap` 列表登记所需支持类，保留已有启动项，由框架按生命周期加载。业务仍按 AutoForm -> SDB -> 复杂 SQL 才 DB 获取能力，不手工注册驱动或重建连接。
- **支持类未加载就排查启动链。** 核对 `db.default_frame` 与已加载类、进程归属、bootstrap 覆盖项及重启是否完成；独立 PHP 测试优先请求正常启动的服务，或使用项目已有的 PHP 测试引导。禁止为了让测试通过，把 `Medoo::start()` 或 `ensureDatabase()` 塞进模型，也不得用捕获异常后调用 `start()` 的方式掩盖配置错误。
- **建表/迁移/种子数据属于应用。** 可以通过框架数据层执行这些业务初始化，但不在其中重新初始化数据库支持层。事务开始、提交、回滚仍由业务按组件 API 管理。
- **遗留 ORM 的公开入口另行核实。** 本地模型文档中的 `DB('think')` / `DB('laravel')` 是通过框架助手按需取得 ORM 环境，与调用适配器 `::start()` 不同；仅既有 ORM 项目按当前版本契约使用，不据此跳过新业务的 AutoForm/SDB 规则。

## 跨数据库兼容

数据库选型与操作系统不是绑定关系。SQLite 可以是正式部署选择；连接与驱动由 `.env`、`config/db.php` 和框架 bootstrap 决定，不因部署到 Linux 就擅自换库。只对项目声明支持的数据库验证兼容，不能承诺改配置就一定兼容所有数据库。

- 优先使用 AutoForm 和 SDB，让查询通过框架数据层适配当前数据库。
- 不依赖某个数据库独有的标识符引号、日期函数、JSON 函数、字段类型、布尔值、自增或 UPSERT 语法。
- 只有复杂需求确实需要 `DB()` 和厂商专用 SQL 时，才允许隔离方言差异，并记录及测试每个正式支持的数据库分支。
- SQLite 测试通过不代表 MySQL/PostgreSQL 的锁、并发、事务隔离、排序、大小写和类型转换行为相同；上线前必须在实际生产数据库上验证。

## AutoForm

以下场景必须使用 `$req->AF($vars)` / `autoForm()`：

- `add`、`update`、`delete`、`toggle`。
- 单条 `get`、列表 `list`、分页 `paginate`。
- 字段验证、查询参数验证、判重和存在性检查。
- `where`、`whereExp`、`query`、`fields`、`order`、`group`、`limit` 能表达的操作。
- 通过 `before`、`after`、独立增删改方法和事务完成的组合写入。

新增示例：

```php
$form = $req->AF([
    'type' => 'add',
    'table' => 'users',
    'method' => 'post',
    'name' => '用户',
    'data' => [
        'user_name' => ['rule' => 'alnum', 'name' => '用户名', 'len' => [6, 30]],
        'user_email' => ['rule' => 'email', 'name' => '邮箱', 'len' => [1, 120]],
        'password' => ['rule' => 'string', 'name' => '密码', 'len' => [8, 100]],
    ],
    'check' => [
        ['user_name', 'repeat'],
        ['user_email', 'repeat'],
    ],
]);
$form->setData('password', password_hash($req->post('password'), PASSWORD_DEFAULT));
$form->handle();

return $req->json(['code' => 0, 'msg' => 'ok', 'id' => (int) $form->id]);
```

单条查询：

```php
$id = validator()->check($req->get('id'), ['rule' => 'pint', 'name' => '用户ID']);
$data = $req->AF([
    'type' => 'get',
    'table' => 'users',
    'id' => $id,
    'index' => 'user_id',
    'fields' => 'user_id,user_name,user_email',
    'name' => '用户',
])->handle();
```

列表和分页使用 `list` / `paginate`，筛选输入写进 `data` 与 `query`，固定条件使用 `where` / `whereExp`。更新和删除必须有经过验证的 `id + index` 或明确条件，禁止无边界写操作。

开启 `'trans' => true` 后必须调用 `commit()`；失败路径调用 `rollback()` 或让组件异常流程回滚。事务中不执行远程 HTTP、邮件或长耗时任务。

## SDB

AutoForm 不适合字段驱动表达时，普通数据库操作使用 `$req->SDB()` / `SDB($req)`，例如复杂链式组合、关联、聚合或需要精细控制的事务步骤。

```php
$rows = $req->SDB()
    ->table('orders')
    ->where('status', 1)
    ->order([['order_id', 'DESC']])
    ->limit(100)
    ->select('order_id,user_id,total');
```

使用前必须能说明 AutoForm 为什么不适合；“SDB 写起来更快”不是理由。完整查询、关联、聚合、锁、事务和底层绑定见 `.agents/doc/md/db/sdb.md`。列表必须有上限或分页；事务保持同一底层连接及明确的提交/回滚所有者，查询构造器的使用遵守下面的状态约束。

### 不把链式写法当作无状态对象

- 当前 `RC\Helper\Db` 的查询条件保存在实例字段，`table()` 会重置部分选项。一个尚未执行的查询不能交错调用会复用同实例的其他查询，否则条件可能被覆盖。
- 同一事务保持同一底层连接；不要为“隔离查询”另开连接丢掉事务，也不要假设 `clone` 在各支持层都安全。每条查询从干净构造器开始，重试时重新构造条件，核对实际实现。
- `select/find/update` 等的返回值依支持层和方法不同：空集、`false`、受影响行数、语句对象不是同一含义。检查组件错误，不能把查询失败显示为空列表，或把更新零行当成已获得租约。
- 对特殊字段名、别名和聚合核对生成 SQL。某些版本的 Medoo 字段解析会把 `max_...` 等普通列误认成聚合表达式；用最小测试核实当前版本的转义或框架 DB 写法，不为此另开 PDO，也不把某个版本的转义法当跨库语法。

## DB

只有 SDB 也无法合理表达的复杂 SQL、数据库厂商专用能力或底层驱动接口，才允许 `DB()` / `database()`。使用时必须：

- 说明 AutoForm 和 SDB 不适用的具体原因。
- 核对当前 `default_frame`、文档和 Helper 源码的方法签名。
- 参数绑定数据值，白名单化动态表名或字段名。
- 控制结果集大小，不把 DB 当作普通查询入口。

Medoo、Think、Laravel 等支持层 API 和返回类型不同，因此不要复制其他项目的 DB 写法。Model 可用于理解遗留项目，但新功能仍遵守 AutoForm -> SDB -> DB 的层级。

框架 DB 返回语句对象或内部依赖 PDO，与业务自行 `new PDO()` 是两回事。必要的底层语句操作仍须有明确能力缺口、框架管理的连接和事务归属，不扩散成第二套数据访问层。

## 批量处理与 SQLite 并发

- 大批量写入使用有界缓冲、批量语句和短事务，复用预备语句/组件能力；避免逐行提交、逐行重复查询以及长事务内的网络/文件计算。
- SQLite WAL 改善读写并行，但不提供多个同时写入者。大体量构建按目标数据库安排单个写入者，计算可并行、查询可并行；不是要求整个项目只有一个 Worker。
- 配置有限等待和针对锁冲突的有限重试；回滚后重试完整的幂等事务，不能对所有异常无限重跑。合并高频心跳/进度小写入，不以增加 Worker 掩盖锁竞争。
- 先检查索引与执行计划、N+1、全量扫描/排序，再考虑缓存或分片。不能按源文件大小盲目分库，或为“多进程”让所有进程竞争同一个写锁。
- 活跃 SQLite 数据库需验证文件系统的锁与共享内存语义；共享挂载不能因路径可写就视作安全本地盘。数据库与 WAL/SHM 保持同一持久目录，备份使用一致性快照。
- 文档中的简化 DSN/`BASE_PATH` 示例不是文件部署方案；新建持久数据库按技能使用 `phar_path() . '/data/database'`，不把现有数据悄悄搬走。

认领、取消、重启恢复的事务边界另见 [durable-tasks.md](durable-tasks.md)。

## 完成检查

- 输入使用 Validator 或 AutoForm `data` 规则。
- 标准 CRUD、单条、列表和分页使用 AutoForm。
- SDB 和 DB 的下沉理由明确且符合层级。
- 没有业务自行建立的 PDO/mysqli 连接、拼接用户输入的 SQL 或重复数据层。
- 没有模型或其他业务代码手动调用数据库适配器 `::start()`、注册驱动或用初始化兜底掩盖 bootstrap 错误。
- 写操作条件明确，事务完整，列表有界。
- HTTP 结果使用 `$req->json()`。
- 已验证声明支持的数据库及其并发行为；专用 SQL 隔离在有说明的框架 DB 适配中，没有散落到业务流程。
