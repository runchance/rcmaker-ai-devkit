# rcmaker目录结构

## 新项目默认结构

由 `runchance/rcmaker-php` 初始化。模板提供最小可运行应用，不附带演示业务；配置和业务生成后归项目维护。

```text
.
├── apps/index/controller/index.php  默认控制器
├── apps/functions.php              公共函数，默认加载
├── config/                         应用、组件、进程和交付配置
├── public/                         静态资源
├── support/middleware/             全部应用共用的中间件目录
├── view/                           按需使用的模板
├── vendor/runchance/rcmaker-php/    Composer 管理的框架和模板
├── index.php                       统一入口
├── composer.json                   项目依赖和自动加载
├── windows.bat                     Windows 初始化时生成，双击启动统一入口
├── .env.example                    完整配置参考，默认仍为独立运行组合
└── .env                            最小运行配置，按需覆盖，不公开提交
```

`data/`、`runtime/` 与 `build/` 在使用时创建。新项目不生成根级 `scripts/`、`tools/`、`windows.php`；交付工具使用 `php index.php interact`。详见[初始化规则](md/project-init.md)。

<details>
<summary>旧版项目壳的扩展示例结构（新初始化器不生成这些演示文件）</summary>

```
.
├── apps                          多应用目录
│   ├── api                       API应用目录(演示应用目录可以删除)
│   │   └── controller            应用控制器目录
│   │       └── index.php         index控制器文件
│   ├── index                     INDEX应用目录(默认应用目录)
│   │   ├──controller             应用控制器目录
│   │   │  └── index.php          index控制器文件
│   │   └──model                  INDEX应用专属模型与业务对象目录
│   │      ├── log.php            Log模型(演示模型文件,可以删除)
│   │      └── user.php           User模型(演示模型文件,可以删除)
│   ├── base.php                  基础函数库(用于框架函数的简写映射)
│   └── functions.php             用户自定义公共函数库（默认自动加载）
│  
├── config                        配置目录
│   ├── app.php                   应用配置
│   ├── autoload.php              这里配置的文件会被自动加载
│   ├── banner.php                CLI启动Banner与进程列表配置
│   ├── bootstrap.php             进程启动时载入的回调类
│   ├── cache.php                 缓存组件配置文件
│   ├── db.php                    数据库配置
│   ├── exception.php             异常配置
│   ├── middleware.php            中间件配置
│   ├── process.php               自定义进程配置
│   ├── queue.php                 队列配置文件
│   ├── redis.php                 redis配置
│   ├── route.php                 路由配置
│   ├── session.php               session配置
│   ├── sms.php                   短信验证码组件配置文件
│   ├── swoole.php                CLI 模式下 Swoole 配置
│   ├── token.php                 令牌组件配置文件
│   ├── view.php                  视图配置
│   └── worker.php                CLI模式下workerman配置
│
├── public                        静态资源目录(fpm模式根目录)
│
├── data                          外置应用数据目录（按需创建，二进制运行时位于可执行文件旁）
│   ├── skills                    应用运行时使用的AI技能库
│   ├── database                  SQLite等本地数据库文件
│   ├── docs                      知识文档和资料文件
│   ├── tests                     AI创建的测试、夹具与诊断程序
│   ├── scripts                   AI创建的脚本与辅助工具
│   ├── sql                       非应用迁移类SQL与参考SQL
│   └── generated                 其他生成文件（可按用途继续分目录）
│
├── runtime                       可清理、可重建的运行状态目录，需要可写权限
│
├── scripts                       传统兼容脚本目录（只保留现有脚本，后续可能删除）
│
├── support                       跨应用共享、产品级统一或独立进程基础库
│   ├── exception                 异常相关
│   │   └── Handler.php           业务异常捕获处理类
│   │
│   ├── middleware                中间件目录
│   │   ├── AuthCheck.php         登录检查（演示文件）
│   │   ├── Hook.php              控制器勾子（演示文件）
│   │   └── StaticFile.php        静态文件中间件（演示文件）
│   │
│   ├── process                   子定义进程目录
│   │   ├── Crontab.php           定时器任务进程（演示示例文件）
│   │   ├── Http.php              独立HTTP|HTTPS协议服务进程（演示示例文件）
│   │   ├── Rpc.php               独立RPC服务进程（演示示例文件）
│   │   ├── Tcp.php               独立TCP协议服务进程（演示示例文件）
│   │   └── Websocket.php         Websocket协议服务进程（演示示例文件）
│   │
│   ├── queue                     队列消费者目录
│   │   └── MyMailSend.php        队列消费者类（演示示例文件）
│   │
│   └── service                   跨应用全局对象与服务目录（大型项目按领域分目录）
│       └── User.php              全局User服务（演示示例文件）
│
├── tools                         项目部署演示、配置、工具类（仅供参考、可以删除,没有文件运用到运行时）
│
├── vendor                        composer安装的第三方类库目录
│
└── view                          视图模板目录
    └── index                     index应用视图模板目录
        ├── blade.blade.php       blade视图模板（演示示例文件）
        ├── index.html            原生视图模板（演示示例文件）
        ├── smarty.html           smarty视图模板（演示示例文件）
        ├── think.html            ThinkPHP视图模板（演示示例文件）
        ├── twig.html             twig视图模板（演示示例文件）
        └── upload.html           文件上传演示模板（演示示例文件）
```

</details>

## 外置 data 目录

`data/` 既保存应用运行时使用的 AI 技能库、本地数据库、知识文档和资料，也是 AI 创建辅助文件的统一工作区。判断标准不是文件用途是否明确，而是它是否属于应用运行所需的框架职责。文件型数据库是明确例外：它虽然是运行依赖，但本质上属于持久数据，仍放在 `data/database/`。

AI 创建的测试、夹具和诊断程序统一放 `data/tests/`，脚本和辅助工具统一放 `data/scripts/`，SQL 放 `data/sql/`，内部说明与参考资料放 `data/docs/`，其他生成文件放 `data/generated/`。即使这些文件用途明确或需要长期保留，也仍放在 `data/`。AI 可以在 `data/` 内按用途自由创建命名清楚的子目录。

控制器、模型、中间件、配置、应用迁移、视图和静态资源属于应用运行结构，必须进入框架规定目录，不能移入 `data/`。开发人员在当前任务中明确指定其他路径时，可以作为仅限本次指定范围的例外。

`runtime/` 只保存日志、缓存、Session、编译视图和临时导入等可删除、可重建内容，维护或部署时可以清理。`data/` 是持久应用数据，不能随清缓存、重启、升级或重新部署删除。清空 `runtime/` 不得造成客户数据库、业务状态、技能库或知识资料丢失。

读取和创建该目录时，根路径必须使用：

```php
$dataPath = phar_path() . '/data';
```

源码运行时，它对应项目下的 `data/`；封装为二进制后，它对应可执行文件旁的 `data/`。目录不存在时由应用递归创建。不要改用 `base_path()`、`BASE_PATH`、当前工作目录或手工判断 PHAR，否则封装后可能错误地指向包内只读路径。

> `.agents/` 保存开发 AI 使用的项目指令和开发技能；`data/skills/` 保存应用自身运行时读取的技能或知识数据，两者用途不同。

所有新建的 SQLite 等文件型数据库都必须放在 `data/database/`，运行时使用 `phar_path() . '/data/database'` 定位；其 `-wal`、`-shm`、journal 等伴随文件与主数据库一并保护。`apps/<app>/database/` 和 `support/database/` 只放迁移器与数据库基础设施代码，不放实际数据库文件。已有项目如果使用 `runtime/database/`，不得直接移动；迁移前需要明确授权，并完成备份、停写、配置切换和回滚验证。

AI 可以按需创建根级 `data/` 目录及其内部子目录，但不得任意新增根目录文件或其他根级目录。开发交接文件 `PROJECT_CONTEXT.md` 是明确例外，按 DevKit 的上下文规则持续维护，不随 DevKit 覆盖或进入二进制；开发人员在当前任务明确指定的其他文件也可作为限定范围的例外。

## 公共函数放在哪里

`apps/functions.php` 已在 `config/autoload.php` 中默认加载。无状态、职责单一、需要在多个位置复用的小方法可以直接放在这里，不必为几个辅助方法分别创建 Service 类。

函数较多时，可以按职责拆成 `apps/order_functions.php`、`apps/report_functions.php` 等文件，并将文件路径加入 `config/autoload.php`。不要在控制器、中间件或进程中零散使用 `require`。

Service 适合完整的业务流程、多个依赖协作、受控状态或事务边界。公共函数内部如果涉及验证、数据库、HTTP、缓存等能力，仍要使用 rcmaker 的 Validator、AutoForm/SDB/DB、`curl()`、`cache()` 等组件，不能在函数中重复实现一套。

## 应用代码与全局 support

只被一个应用使用的普通代码统一放在 `apps/<app>/`，再按职责使用 `model/`、`bootstrap/`、`database/`、`http/` 等子目录。例如 API 应用的数据模型和数据库迁移分别使用 `apps/api/model/`、`apps/api/database/`，命名空间与目录一致。

中间件是框架固定目录：所有中间件实现统一放在 `support/middleware/`，通过 `config/middleware.php` 配置全局、应用和静态中间件。即使中间件只服务一个应用，也不要创建 `apps/<app>/middleware/`。

不要仅因为类名或技术角色是 Bootstrap、Database、HTTP、Security 就新建对应的 `support/*` 目录。`support/<responsibility>/` 只保存被多个应用实际共享的代码、整个产品统一使用的基础设施或独立进程能力。创建前应先确认真实调用方；预计未来可能复用不算依据。

应用专属 Bootstrap 放在 `apps/<app>/bootstrap/`，通过 `config/process.php` 中所属 `type=app` 进程组的 `bootstrap` 配置加载。`config/bootstrap.php` 只加载所有 APP 都需要的全局启动能力。一个进程组承载多个应用时，必须确认追加的 Bootstrap 对组内所有应用都安全。

大型项目的全局代码较多时，应按业务领域继续拆分，例如 `support/service/auth/`、`support/database/migration/`，并保持命名空间与目录一致。不要在任何 `support/*` 目录大量平铺文件，也不要使用 `Common`、`Misc` 等难以判断职责的分类。

> `scripts/` 是待废弃的传统兼容目录。AI 创建的新脚本和辅助工具一律放入 `data/scripts/`，即使用途明确或需要长期保留也不写入根级 `scripts/` 或 `tools/`。运行时、构建和其他生成结果不得写入根级 `scripts/`。
