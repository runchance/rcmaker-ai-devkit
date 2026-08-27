---
name: rcmaker-development
description: Develop, extend, debug, optimize, test, and package rcmaker PHP applications under mandatory framework-native reuse rules. Use for rcmaker controllers, APIs, CRUD, routes, middleware, request/response handling, data collection, databases, models, SDB, AutoForm, validation, cache, Redis, sessions, tokens, queues, built-in components, multi-application configuration, APP process groups, Workerman or Swoole runtimes, static preload, performance, source protection, buildBin, x86_64, or AArch64 delivery.
---

# rcmaker 快速开发

使用 rcmaker 已有能力完成需求。目标不是写出“能运行的通用 PHP”，而是写出符合当前 rcmaker 项目约定、可在常驻内存和多进程环境中稳定运行的代码。

> **硬性契约：框架已经提供的能力，业务代码必须复用，禁止自行实现同类功能。** 不知道 API、觉得原生写法更快、习惯其他框架、想减少查文档时间，都不是绕过 rcmaker 的理由。AI 生成的独立测试文件和测试夹具可以使用原生能力验证框架行为，但例外不得进入生产目录或被业务代码引用。

> **项目开发默认禁止修改 `vendor/`。** `vendor/` 通常只用于检索、接口核对和问题定位。只有开发人员明确声明当前任务属于框架维护，并明确授权修改已安装的框架源码时，才能在授权包和任务范围内编辑；不得把这项特许延伸到普通业务开发或其他依赖。

原生 PHP 语法可以正常使用，包括控制流、数组与字符串处理、领域算法、数据转换和框架未覆盖的业务逻辑。禁止的是用原生 PHP 或第三方包重复实现 rcmaker 已有的请求、响应、验证、数据库层、缓存、会话、Token、队列、HTTP 客户端等能力。

## 不可跳过的原则

1. **先查框架，再写代码。** 实现请求、响应、数据库、验证、CRUD、缓存、会话、鉴权、队列、分页、数据抓取、HTTP 客户端、文件或文档功能前，必须先确认 rcmaker 是否已有能力。在完成能力检索前，不得开始写替代实现。
2. **框架能力不是“优先项”，而是唯一默认实现。** rcmaker 已提供合适能力时必须使用；禁止因为更熟悉原生 PHP、PDO、cURL、第三方 SDK 或其他框架而重复实现。
3. **使用 AI 本地文档。** 项目已在 `./.agents/doc/` 提供完整 V3 文档，所有框架任务必须优先读取这里的对应 Markdown；接口仍不明确时查看 `vendor/runchance/rcmaker-framework/src/`。仅本地文档确实缺失时才访问 `https://rcmaker.runchance.com/doc/`，不要猜方法名或参数。
4. **验证必须使用验证器。** 所有外部输入校验必须使用 `validator()` / `VD()` 的 `input()`、`check()`，或 AutoForm 的 `data` 验证规则；不得用散落的正则、`filter_var()` 或类型判断替代验证器组件。
5. **数据库按固定层级选择。** 标准 CRUD、列表、分页和字段驱动操作使用 AutoForm；不适合 AutoForm 的普通数据库操作使用 `SDB()`；只有 AutoForm 与 SDB 都无法合理表达的复杂 SQL 才允许使用 `DB()` / `database()`。业务代码不得直接创建 PDO 或 mysqli 连接。
6. **第三方包是补充。** 只有框架没有对应能力、现有能力明显不适合需求，或用户明确指定时，才引入 Composer 包。先检查 `composer.json` 和现有依赖。
7. **不得静默绕过。** 只有当前版本确实没有所需能力时，才允许新增实现。实施前必须给出项目搜索、文档和源码三项核对结果，说明缺口、替代方案及常驻进程风险。
8. **测试例外必须隔离。** 独立测试、测试夹具和一次性诊断脚本可以使用原生 HTTP、PDO 或底层运行时 API 做独立验证；不得把测试回退代码复制到 `apps/`、`support/` 或生产进程中。测试位置仍按第 12 条确定。
9. **开发环境不能决定业务实现。** Windows 通常只是单进程开发环境，可能使用 SQLite 和 file 缓存；正式环境通常是 Linux 多进程，并切换到 Redis、MySQL 或 PostgreSQL。业务代码必须通过 rcmaker 配置与组件保持可移植，禁止写死平台、进程数、数据库驱动、SQL 方言、缓存驱动、连接地址或本机路径。
10. **自定义能力必须遵守项目目录边界。** 只有确认 rcmaker 没有对应能力后，才能新增实现；控制器、模型、中间件、配置、视图、静态资源和其他生产代码必须按职责进入框架既有目录。禁止为了省事在项目根目录创建控制器、服务、模型、任务、脚本、测试、样例或临时文件。开发人员在当前交互中明确指定路径或明确批准例外时，可在授权范围内偏离本条目录限制；不得自行推定、扩大或延续该特许。
11. **`scripts/` 严禁写入。** `scripts/` 只保留随时可能删除的传统兼容脚本。除非开发人员明确要求维护某个已有传统脚本，否则不得在该目录创建、修改、格式化、生成、缓存或写入任何文件，也不得让新功能依赖该目录。
12. **AI 辅助文件和持久数据库使用 `data/`。** 判断标准不是用途是否明确，而是文件是否属于应用运行所需的框架职责。由 AI 创建且不属于控制器、模型、中间件、配置、应用迁移、视图、静态资源等运行结构的文件，即使用途明确，也统一放入 `data/`：测试和夹具放 `data/tests/`，脚本放 `data/scripts/`，SQL 放 `data/sql/`，内部文档放 `data/docs/`，其他样例、诊断和生成物放 `data/generated/` 或语义更清楚的子目录。AI 可以在 `data/` 内按用途自行建目录，不得改放根级 `tests/`、`tools/`、`.tmp/`、传统 `scripts/` 或任意 `support/*`。开发人员在当前任务中明确指定路径时可以单次特许。有明确运行职责的代码仍必须进入框架目录，不能移入 `data/`；但 SQLite 等文件型数据库是持久数据，即使项目运行依赖，也必须放在 `data/database/`，其 `-wal`、`-shm` 等伴随文件使用同一目录。`apps/<app>/database/` 和 `support/database/` 只放迁移器与数据库基础设施代码，不放实际数据库文件。运行时访问数据根目录必须使用 `phar_path() . '/data'`，数据库目录使用 `phar_path() . '/data/database'`；禁止用 `base_path()`、`BASE_PATH`、当前工作目录或手工判断 PHAR。目录不存在时由应用递归创建。`runtime/` 只放允许清理和重建的运行状态，`data/` 不得随清缓存、重启、升级或重新部署整体删除。
13. **公共小方法优先使用函数，不滥建 Service。** 无状态、职责单一、需要跨位置复用的公共方法放入已自动加载的 `apps/functions.php`。函数较多时可按职责创建 `apps/<name>_functions.php` 等文件并登记到 `config/autoload.php`，不得在控制器中零散 `require`。只有完整领域流程、依赖协作、受控状态或事务边界确实需要对象职责时才创建 Service，禁止为若干独立小方法在 `service` 下拆出多个类。公共函数仍必须复用验证器、AutoForm/SDB/DB、`curl()`、缓存等 rcmaker 能力。
14. **应用代码归应用，框架固定目录除外。** 只属于一个应用的代码必须放在 `apps/<app>/` 下，并按职责使用 `model/`、`bootstrap/`、`database/`、`http/` 等子目录。中间件是框架固定例外：所有中间件实现统一放在 `support/middleware/`，通过 `config/middleware.php` 配置全局、应用和静态中间件，禁止创建 `apps/<app>/middleware/`。不得仅因为类名或技术角色是 Bootstrap、Database、HTTP、Security 就创建其他对应 `support/*` 目录；这些目录只保存被多个应用实际共享的全局对象、产品级统一基础设施或独立进程能力。应用专属 Bootstrap 必须放在所属应用，并只注册到承载该应用的 APP 进程组。创建其他新的 `support/*` 目录前，必须列出真实的多应用调用方或进程级用途；大型项目还要按稳定业务领域继续分目录和匹配命名空间，禁止平铺堆积。
15. **代码必须便于人类阅读和审查。** 新增或修改的类、方法和公共函数必须有准确注释，说明职责、调用场景和使用方法；公开接口还要写清参数、返回值、异常和必要示例。代码必须正常换行和格式化，使用可理解的命名与结构，禁止压缩成难以阅读的一行代码、堆叠表达式或仅追求短小的写法。
16. **`vendor/` 默认只读。** 普通项目任务只能阅读当前安装版本源码。仅当开发人员明确指定“框架维护任务”并授权目标包时，框架开发者可以直接编辑该包；修改必须包含测试、文档和可发布的完整实现，不能把临时线上补丁伪装成框架开发。

## 每次实现前必须读取

- 所有编码任务：先读 [framework-capabilities.md](references/framework-capabilities.md)。
- HTTP、控制器、路由、中间件、请求或响应：再读 [project-workflow.md](references/project-workflow.md)。
- 数据库、模型、CRUD、列表或分页：再读 [data-access.md](references/data-access.md)。
- 验证、缓存、Redis、Session、Token、队列或其他组件：再读 [components.md](references/components.md)。
- 多应用、APP 进程组、Workerman、Swoole、静态应用：读 [runtime-and-processes.md](references/runtime-and-processes.md)。
- CLI 启动 Banner、颜色、内置变量或进程列表：读 `.agents/doc/md/banner.md`。
- 开发管理控制台、后台管理、运营平台或内部工作台：如果用户没有指定前端框架且项目没有既有前端框架，同时读取 `../pear-admin-product-ui/SKILL.md`，按其中流程下载并使用 Pear Admin 模板；用户指定的技术选型和项目既有选型优先。
- 新建管理控制台的后端默认使用 rcmaker Token 组件提供 JWT 鉴权；静态控制台必须绑定独立 `type=app` 进程组并完成核心资源预加载，不得与主 APP 进程组混合运行。具体配置与验收读取 Pear Admin Skill 的 `references/rcmaker-patterns.md` 和 `references/acceptance-checklist.md`。
- 修改框架源码、请求生命周期、配置继承、Worker 回收或静态预热机制：读 [framework-internals.md](references/framework-internals.md)。
- 性能、并发、安全或代码审查：读 [quality-and-performance.md](references/quality-and-performance.md)。
- 启动失败、404、端口、Windows、依赖兼容、状态污染或压测异常：读 [diagnostics.md](references/diagnostics.md)。
- 打包、加密、独立运行或不同 CPU 架构：读 [delivery.md](references/delivery.md)。
- 不确定能力或文档位置：读 [documentation-map.md](references/documentation-map.md)，再打开对应原文。

不要只凭本文件中的速查表直接猜复杂组件用法。涉及组件时打开 `.agents/doc/` 中的对应文档并核对当前源码。

## 编码前能力闸门

任何生产代码实现前，必须按顺序完成：

1. 搜索目标应用和 `support/` 的相邻实现，确认项目已经采用的框架写法。
2. 在 [framework-capabilities.md](references/framework-capabilities.md) 定位能力，并打开对应 `.agents/doc/md/` 原文。
3. 对方法签名、返回类型或常驻复用行为不确定时，检查 `src/Start.php`、`src/Request.php` 和对应 Helper 源码。
4. 写出本次能力映射，例如“抓取=`curl()`、验证=`validator()`、数据=`AutoForm` 或 `SDB()`、响应=`$req->json()`”。
5. 仅当前三步均确认没有能力时，才评估现有 Composer 依赖、新依赖或小型自定义实现。
6. 自定义实现开始前先判断文件是否参与应用运行：参与运行的实现再确定所属应用和共享范围，只有单应用调用时进入 `apps/<app>/`，确认多应用共享或进程级全局用途后才进入 `support/`；不参与运行的 AI 测试、脚本、SQL、文档和其他辅助产物，无论用途是否明确都按用途放入 `data/<分类>/`。不得以项目根目录、根级 `tests/`、`tools/` 或新建 `support/*` 作为辅助文件位置。

“搜索不到自己猜测的方法名”不等于框架没有能力。应按需求关键词、助手函数、组件类名和文档目录继续查找。

本 AI DevKit 只维护 `.agents/doc/` 中的本地文档快照，不假设目标项目存在 `official/doc/`。上游 rcmaker 框架文档更新后，应在发布新版 AI DevKit 时刷新对应 `.agents/doc/` 文件并同步检查 Skill 引用；`.agents/doc/` 是后续 AI 成员的本地事实来源，不能滞后。

## 框架原生基线

| 需求 | 默认使用 | 不应作为首选 |
| --- | --- | --- |
| 读取请求 | `$req->get()`、`post()`、`header()`、`cookie()`、`file()`、`rawBody()` | 直接读取 `$_GET`、`$_POST`、`$_SERVER` |
| JSON 响应 | `return $req->json($data)` | `json_encode()` + 手工 Header/echo |
| 普通响应 | `$req->response($body, $status, $headers)` | 直接 `header()`、`http_response_code()`、`echo` |
| 视图 | `$req->V($template, $vars)` | 控制器内手工 `include` 模板 |
| 所有外部输入验证 | `validator()` / `VD()` 的 `input()`、`check()`；AutoForm 字段使用 `data` 规则 | 手工正则、`filter_var()`、散落类型判断代替验证器 |
| 标准 CRUD、列表、分页 | `$req->AF($vars)` / `autoForm()` | 手写重复增删改查或直接下沉数据库连接 |
| AutoForm 不适合的普通数据库操作 | `$req->SDB()` / `SDB($req)` | PDO、mysqli、自建查询构造器 |
| SDB 无法表达的复杂 SQL | `DB()` / `database()`，并说明为什么 SDB 不适用 | 把 DB 当作普通查询默认入口 |
| 缓存 | `cache()` | 自制文件缓存或进程内数组冒充共享缓存 |
| Redis | `redis()` / `RD()` | 每次请求 `new Redis()` 并重新连接 |
| Session | `$req->session()` / `$req->S()` | `session_start()`、直接操作 `$_SESSION` |
| Cookie | `$req->cookie()`、`$req->SC()`、响应 `cookie()` | 直接 `setcookie()` |
| Token 鉴权 | `$req->token()` / `$req->T()` | 自行拼装 JWT 流程 |
| 队列 | `queue()->send()` + `support/queue` 消费者 | 请求里同步执行耗时工作或自造队列协议 |
| 分页 | SDB `paginate()` / `RC\Helper\Paginator` | 每个接口重新实现页码和元数据 |
| 数据抓取、外部 API、Webhook 回调外发、文件下载 | `curl()`；并发使用 `curl(true)` | `curl_init()`、Guzzle、自写 Socket、URL `file_get_contents()`、shell `curl/wget` |
| 下载/文件响应 | `$req->D()` 或 `$req->response()->file()/download()` | `readfile()` + 手工响应头 |
| 环境值 | `rcEnv($name, $default)` 和现有配置文件 | 业务代码硬编码端口、凭据或路径 |

## 强制执行流程

### 1. 确定边界

明确目标应用、控制器/进程、入口路由、输入、输出、持久化、权限、运行引擎和部署方式。检查：

- `composer.json`、`.env.example` 和相关 `config/*.php`。
- 目标 `apps/<app>/`、`support/` 及相邻实现。
- 对应官方文档和框架源码。
- 现有测试、响应结构、数据库引擎和命名习惯。

### 2. 输出能力选择

编码前在内部形成一份能力选择：

```text
请求=$req API
响应=$req->json()
验证=validator()->input()
数据=AutoForm -> SDB() -> 复杂 SQL 才 DB() 的三级选择
缓存/会话/鉴权/队列=对应 rcmaker 组件
```

若某项不用框架能力，先核实框架确实不支持，不能直接省略这一步。

### 多应用、多进程和静态应用决策

- 普通 HTTP 应用默认属于主 APP 进程组；不设置 `bind_process`。
- 需要独立端口、进程数、重启或资源配额时，在 `config/process.php` 创建 `type => 'app'` 进程组，并在 `config/app.php` 用 `bind_process` 绑定。
- 多个应用可以绑定同一个 APP 进程组；绑定组未启用或未启动时，这些应用不生效，不得自动回退主 APP。
- 不得让主 APP 和自定义 APP 依靠同端口 `reusePort` 按 Host 分流；使用不同内部端口和反向代理。
- 队列消费者、定时任务、采集守护进程、TCP/WebSocket/Text 服务使用普通自定义进程，不伪装成 `type=app`。
- AI 新建静态应用时，默认显式设置 `enable_static_file => true` 和 `enable_static_preload => true`；纯静态站同时设置 `static_only => true`。只有资源很大、频繁变化或内存预算不允许时才关闭预加载，并说明原因。
- 静态应用可用 `bind_process` 独立到专用 APP 进程组。Linux 全局预热后 fork 并通过写时复制继承；Windows 按应用所属进程组分别预热，不是假设存在跨进程共享缓存。

### Windows 开发与 Linux 生产兼容

- Windows 不支持或未启用多进程时，只能证明单进程开发流程可用，不能证明跨 Worker 状态、锁、事务、缓存一致性和并发行为正确。
- 不得把可变业务状态保存在静态属性、全局数组、单例字段或本地临时文件中。需要跨请求、跨 Worker 或跨机器共享的状态，必须通过 `cache()`、Session、Redis 或数据库等框架能力保存。
- SQLite、file 缓存只可作为可配置的开发驱动。通过 `.env` 和 `config/*.php` 选择驱动与连接，业务代码不得出现固定 DSN、Redis 地址、缓存目录或数据库厂商判断。
- 优先使用 AutoForm、SDB 和 `cache()` 等抽象，避免依赖 SQLite/MySQL/PostgreSQL 特有的引号、函数、字段类型、布尔值、日期、UPSERT 或自增语义。确需厂商专用复杂 SQL 时，将差异隔离并明确测试目标数据库。
- 文件路径使用项目路径助手和跨平台路径处理；业务逻辑不得写死盘符、反斜杠、`/tmp`、用户目录或 Linux 命令。
- 上线前必须在 Linux 的实际进程数、数据库和 Redis/cache 驱动下验证启动、并发、事务、状态共享和重启；Windows + SQLite + file cache 的测试不能替代这一步。

### 3. 实现最小完整链路

按“配置 -> 路由/控制器 -> 验证 -> 应用对象或全局能力/数据 -> 框架响应 -> 测试”完成垂直功能。控制器负责传输边界；复杂业务先进入所属应用的职责目录，只有已证明跨应用共享或属于产品级、进程级基础设施时才进入 `support/`。不要为简单功能发明新架构。

文件放置遵守以下边界：

- 单应用代码统一放在 `apps/<app>/`：控制器进入 `controller/`，数据模型、领域对象和业务对象进入 `model/`，应用专属启动类、数据库基础设施和 HTTP 协作代码分别进入 `bootstrap/`、`database/`、`http/`。
- 所有中间件实现统一放在 `support/middleware/`；它属于哪个应用、是否全局执行或是否用于静态请求，由 `config/middleware.php` 配置决定，不按应用创建中间件目录。
- 无状态、职责单一、跨位置复用的公共方法：优先使用 `apps/functions.php`；拆分文件仍放在 `apps/` 并登记到 `config/autoload.php`。
- 只有被多个应用实际复用的全局代码、产品级统一基础设施或独立进程能力才放 `support/<responsibility>/`。例如全局 Service 使用 `support/service/`，产品级迁移器可使用 `support/database/`，所有 APP Worker 共用的启动策略可使用 `support/bootstrap/`。
- 大型项目中每个 `support/<responsibility>/` 都要继续按业务领域分类并匹配命名空间，不能只对 `service/` 分类而让其他全局目录继续平铺。
- 应用专属 Bootstrap 类放 `apps/<app>/bootstrap/`，通过 `config/process.php` 中所属 `type=app` 进程组的 `bootstrap` 配置追加；不能为了方便放进全局 `config/bootstrap.php` 让所有进程加载。
- 应用、路由、中间件、进程和组件配置：`config/`。
- 模板与公开资源：`view/`、`public/`。
- 应用自己的技能库、本地数据库、知识文档和持久资料：`data/` 下按职责分目录，统一从 `phar_path() . '/data'` 访问。SQLite 等运行依赖的文件型数据库及其 `-wal`、`-shm` 文件固定放 `data/database/`。
- 不属于应用运行结构的 AI 辅助文件：无论用途是否明确，都统一放入 `data/<分类>/`。测试用 `data/tests/`，脚本用 `data/scripts/`，SQL 用 `data/sql/`，说明资料用 `data/docs/`，其他生成物用 `data/generated/`；可按实际职责继续细分。
- 可清理、可重建的日志、缓存、Session、编译结果和临时文件：`runtime/`。
- AI 创建的测试、夹具和诊断程序：统一放入 `data/tests/`，不因测试目标或用途明确而改放根级 `tests/`。
- AI 创建的脚本和辅助工具：统一放入 `data/scripts/`，不因用途明确或长期保留而改放 `tools/`，并且不得写入或依赖待废弃的根级 `scripts/`。
- 应用运行所需的专属迁移和数据库基础设施放 `apps/<app>/database/`，产品级共享迁移可放 `support/database/`；除此以外，AI 创建的 SQL 无论用途是否明确都放 `data/sql/`。
- 根目录仅保留框架既有入口、项目级清单和用户明确要求的仓库级入口。新增根目录文件必须说明为什么现有职责目录都不适用。

开发人员明确要求非标准目录或根目录文件时，以本次明确授权为准，并在交付说明中记录文件用途。目录特许只作用于指定文件或任务，不代表可以绕过框架能力复用、验证、数据库、运行安全或其他规则；这些规则需要分别得到明确授权才可调整。

### 4. 保持代码可读、可懂、可审查

- 每个新增或修改的类都要有类级 PHPDoc，说明它负责什么、在 rcmaker 哪一层使用，以及典型创建或调用方式。
- 每个新增或修改的方法都要有方法级 PHPDoc。公开方法说明用途、调用时机、参数、返回值、可能抛出的异常和使用方式；受保护或私有方法说明内部职责及由哪个流程调用。
- 使用 `@param`、`@return`、`@throws` 等准确标注非显而易见的契约；类型已由 PHP 签名完整表达时仍需用自然语言说明业务含义，不能只重复类型。
- 简单公开方法可以在类级示例中统一展示，复杂方法应在自身 PHPDoc、对应文档或测试中给出最小调用示例。示例必须使用 rcmaker 正确接口，不能展示被禁止的原生替代方案。
- 变量、类和方法名要表达业务含义。复杂条件、状态转换、并发边界或兼容处理前写简短原因注释；不要写“给变量赋值”一类无信息注释。
- 一条语句正常占一行，数组、条件、链式调用和参数列表按项目风格展开。禁止压缩 PHP、删除必要空白、连续堆叠三元表达式、滥用单字母变量或把完整业务流程塞进巨大闭包。
- 方法保持单一职责。出现多阶段处理时拆成有名字的方法，让审查者可以沿“入口 -> 验证 -> 业务 -> 数据 -> 响应”理解流程；不要为了减少文件或行数牺牲结构。
- 注释必须与代码同步更新。过期、误导或复制粘贴的注释属于缺陷；不能用大段注释掩盖命名和结构问题。

### 5. 检查常驻内存安全

- 不在静态属性、全局变量、单例或长期回调里保存 Request、Response、连接、Session、用户或上传文件。
- Swoole 每个请求使用新的 rcmaker Request/Response 包装对象，禁止按 `$fd` 复用。
- Workerman 的复用必须依赖框架 `set()` / `unset()` 完整清理请求状态。
- Swoole 协程模式要确认数据库、Redis、HTTP 客户端和第三方 SDK 的协程安全性。

### 6. 验证框架使用情况

先运行 Skill 自带审计脚本检查业务目录，再检查本次改动：

```shell
php .agents/skills/rcmaker-development/scripts/audit-framework-usage.php apps support
```

审计命中必须逐项处理；测试目录会自动跳过。必要时再搜索通用 PHP 回退写法：

```powershell
rg -n "json_encode\s*\(|new\s+\\?PDO|mysqli_|session_start\s*\(|setcookie\s*\(|curl_init\s*\(|header\s*\(" apps support
```

命中不一定错误，例如签名、日志或队列内部序列化可以使用 `json_encode()`；但每个生产代码命中都要给出用途，确认不是在重新实现 rcmaker 已提供的请求、响应或组件能力。数据抓取中的原生网络调用不属于可接受回退，必须改用 `curl()`，除非已经证明框架客户端不支持目标协议。

### 7. 测试和交付

- 对修改的 PHP 文件运行 `php -l`。
- 运行最接近改动的测试；生命周期变化要增加 keep-alive、跨请求隔离或进程归属测试。
- 配置、bootstrap、路由或进程变化后重启对应进程组。
- 打包变化需在目标架构做独立二进制冒烟测试。

## 明确禁止

- 不得用 `json_encode()`、手工 Content-Type 和 `echo` 代替 `$req->json()` 返回 HTTP JSON。
- 不得在 rcmaker 业务代码中自行创建 PDO、mysqli 或 Redis 长连接。
- 不得跳过数据库三级选择：能用 AutoForm 不直接写 SDB，能用 SDB 不直接写 DB；使用 DB 时必须说明复杂 SQL 需求。
- 不得用手工正则、`filter_var()` 或散落类型判断替代框架验证器处理外部输入。
- 不得直接使用 PHP 原生 Session、Cookie、上传和响应 API 绕过 Request/Response 适配层。
- 不得在已有 Validator、AutoForm、Paginator、Cache、Token、Queue、Curl 等组件满足需求时自行复制一套。
- 不得在数据采集、网页抓取、第三方 API、文件下载或回调通知中使用原生 cURL、Guzzle、URL 流或 shell 网络命令；统一使用 `curl()` / `curl(true)`。
- 不得为了一个功能随意安装与框架已有能力重复的 Composer 包。
- 不得假设其他框架的 `config()`、`request()`、`response()`、ORM 或容器 API 在 rcmaker 中存在。
- 未经开发人员明确指定框架维护身份和目标包，不得修改 `vendor/`；即使获得特许，也只能修改授权的框架包，不能顺带改动其他 Composer 依赖。
- 未经开发人员明确要求维护已有传统脚本，不得向 `scripts/` 写入任何文件，也不得让新功能依赖它。
- 不得把 AI 创建的测试、脚本、SQL、说明或生成文件散落到项目根目录、`tools/`、`tests/`、`.tmp/` 或任意 `support/*`；无论用途是否明确，都放入对应的 `data/<分类>/`。
- 不得使用 `base_path()`、`BASE_PATH`、当前工作目录或手工 PHAR 判断定位外置 `data/`；必须使用 `phar_path() . '/data'`。
- 不得把需要持久保留的技能、数据库或文档放入可清理的 `runtime/`，也不得在清理 `runtime/` 时连带删除 `data/`。
- 不得把 SQLite 等实际数据库文件放入 `runtime/database/`、`apps/<app>/database/` 或 `support/database/`；统一放入 `phar_path() . '/data/database'`。框架的 `database/` 职责目录只保存迁移器和数据库基础设施代码。
- 不得为了若干无状态辅助方法在 `service` 下创建多个类，也不得把应由 Service 承担的完整业务流程、状态或事务塞进全局函数。
- 不得把单个应用专属对象放入 `support/service/`，也不得因预计未来可能复用而提前提升；没有真实跨应用调用时应留在 `apps/<app>/model/`。
- 大型项目不得把全部全局对象平铺在 `support/service/` 根层；必须按领域拆分目录和命名空间。
- 不得看到 Bootstrap、Database、HTTP、Security 等技术名称就新建 `support/bootstrap`、`support/database`、`support/http`、`support/security`；必须先证明它由多个应用共享或属于产品级、进程级基础设施。
- 不得把应用专属 Bootstrap 注册为全局 Bootstrap；应放在 `apps/<app>/bootstrap/` 并只追加到所属 APP 进程组。一个进程组承载多个应用时，还必须确认该启动行为对组内所有应用都安全。
- 不得创建 `apps/<app>/middleware/`；无论中间件服务一个还是多个应用，实现都放在 `support/middleware/`，归属关系写入 `config/middleware.php`。
- 未经开发人员明确特许，不得在项目根目录随意创建业务 PHP、服务、模型、任务、测试、演示、下载文件或临时输出；应用运行所需文件移入框架职责目录，其余 AI 辅助文件移入对应 `data/<分类>/`，确认无用的生成物才删除。
- 不得提交压缩、混淆、无正常换行、命名含糊或需要反向推理才能看懂的业务代码；交付二进制或加密产物不影响源代码必须可读的要求。
- 不得省略新增或修改类、方法的职责和使用说明，也不得用机械注释代替真实的业务契约。

## 完成标准

- 使用了当前项目和 rcmaker 的原生接口，而不是通用 PHP 替代实现。
- 原生 PHP 仅用于正常语言逻辑和框架未覆盖的领域实现，没有重复实现框架组件。
- 已列出本次能力映射，并通过框架复用审计；所有生产代码命中均已消除或具有“框架当前不支持”的源码证据。
- 每个复杂组件的调用签名均已从当前文档或源码核实。
- 输入经过验证，输出使用框架响应，数据层与项目配置一致。
- 无跨请求、跨协程、跨应用或跨进程状态污染。
- Windows 开发配置与 Linux 生产配置可以仅通过环境和配置切换；业务代码没有写死数据库、缓存、路径或单进程假设。
- 应用持久数据位于 `data/` 并通过 `phar_path() . '/data'` 访问；运行依赖的文件型数据库位于 `data/database/`，其伴随文件不会因清理 `runtime/` 丢失。所有不属于应用运行结构的 AI 测试、脚本、SQL、文档和生成物，无论用途是否明确，也已分类放入 `data/tests/`、`data/scripts/`、`data/sql/`、`data/docs/` 或其他语义清楚的子目录。
- `scripts/` 没有新增或被写入文件，新功能也不依赖该待废弃目录。
- 公共函数与 Service 的选择符合职责边界；新增函数文件已由 `config/autoload.php` 统一加载，没有控制器内散落加载。
- 应用专属代码位于对应 `apps/<app>/<responsibility>/`；每个新增 `support/*` 目录都有明确的多应用调用方、产品级基础设施或进程级用途，并在数量较多时按领域归类。
- 应用专属 Bootstrap 只在所属 APP 进程组加载，没有无意影响主 APP、其他 APP 组或普通自定义进程。
- 中间件实现全部位于 `support/middleware/`，全局、应用和静态归属由 `config/middleware.php` 正确配置。
- 所有新增文件均位于正确职责目录；没有无理由新增根目录文件，也没有遗留临时、演示或诊断文件。
- 新增或修改的每个类、方法都有准确说明和使用方式；代码格式、命名和分层可以让开发人员直接阅读并完成审查。
- 没有引入重复组件、无界缓存、无界查询、同步耗时任务或不必要的热路径开销。
- 测试通过；无法运行的检查、需要的重启和部署条件已明确说明。
