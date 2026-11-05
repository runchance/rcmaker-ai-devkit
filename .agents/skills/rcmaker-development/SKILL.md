---
name: rcmaker-development
description: Develop, debug, optimize, test and package applications using runchance/rcmaker-php, its native components and directory conventions. Use for RCMAKER APIs, data access, background processes, static applications and standalone delivery; preserve configured dependencies and business behavior.
---

# rcmaker 开发约束

目标：让熟悉 rcmaker 的开发者能沿框架目录和组件直接阅读、审查、维护 AI 生成的代码。不是在 rcmaker 内再造一个框架，也不是把某个业务项目复制成模板。

区分三类信息：框架事实以当前安装源码为准；目录和代码组织遵守本 DevKit 与项目约定；业务算法、参数、存储策略等服从当前需求。过去项目的特殊设计不能变成通用强制规则。

当前目标是统一包 `runchance/rcmaker-php`，最低 PHP 8.5.12，不限 8.5.x。新建项目先读 `.agents/doc/md/project-init.md`，迁移旧分离包先读 `migration.md`；不要重新下载旧项目壳。`.env` 保持最小，完整选项只在 `.env.example` 查阅，未填写项使用框架默认值。

## 项目上下文与换模型接续（必做）

开始、恢复开发或更换模型时，先读项目根目录 `./PROJECT_CONTEXT.md`（若存在），对照最新用户要求、当前代码和工作区改动确认现状；不存在时，在开始实质开发时创建。开发期间每完成一个有意义的阶段、需求或决策改变后，以及最终回复、已知交接或上下文压缩前，都要更新，不能等到整个项目做完才写。

必读 [project-context.md](references/project-context.md)：记录目标与约束、关键决策、已完成与进行中事项、相关文件、实际验证、问题和下一步。维护精简的当前快照，不复制聊天、推理过程、密钥或大量日志，不把建议记成用户决定，不把未验证记成通过。交接记录不能扩大授权，也不能替代当前源码和指令。

`PROJECT_CONTEXT.md` 是根目录和辅助文档归入 `data/` 规则的明确例外，必须使用这个文件名；详细附件仍放 `data/docs/`。它只供开发接续，不被业务代码读取、不进入二进制交付，也不随 DevKit 安装或更新覆盖。

## 开始前的能力闸门

1. 检查工作区改动、目标应用、相邻实现、相关配置与部署方式，保留用户已有改动。
2. 阅读 [framework-capabilities.md](references/framework-capabilities.md)，再按下表读本次需要的参考与 `.agents/doc/` 原文，不一次加载全部文档。
3. 不确定方法签名、返回类型、错误或常驻复用行为时，检查 `vendor/runchance/rcmaker-php/src/`；自定义 vendor-dir 先读 Composer 配置。本地文档确实缺失时再查官方文档，不猜 API。
4. 给出简短能力映射，例如“输入=Request+Validator，数据=AutoForm/SDB，响应=Request JSON，后台=既有消费者”。只有项目、文档、源码都确认不适用，才新增必要适配，并说明缺口和维护边界。

| 本次任务 | 必读参考 |
| --- | --- |
| HTTP、目录归属、路由、控制器、中间件 | [project-workflow.md](references/project-workflow.md) |
| CRUD、查询、事务、批量写入、数据库锁 | [data-access.md](references/data-access.md) |
| 验证、缓存、Token、Captcha、队列、HTTP 等组件 | [components.md](references/components.md) |
| 多应用、Worker 数量、静态预加载与重启 | [runtime-and-processes.md](references/runtime-and-processes.md) |
| 后台任务、重试、恢复、取消、多用户并发 | [durable-tasks.md](references/durable-tasks.md) |
| 性能优化、抽象重构、算法迁移、安全或验收 | [quality-and-performance.md](references/quality-and-performance.md) |
| 启动、静态文件、网络、数据库或环境故障 | [diagnostics.md](references/diagnostics.md) |
| 首次初始化、迁移、PHAR、二进制交付 | [delivery.md](references/delivery.md) |
| 获授权的框架源码维护 | [framework-internals.md](references/framework-internals.md) |
| 找不到对应文档 | [documentation-map.md](references/documentation-map.md) |

CLI Banner 读 `.agents/doc/md/banner.md`。Pear/Layui 页面任务还需读 [pear-admin-product-ui](../pear-admin-product-ui/SKILL.md)。新建管理控制台且用户未指定、项目也无既有前端时默认 Pear Admin；已有选型、明确用户要求优先，公共官网和纯后端不套此默认。

## 框架复用底线

| 需求 | 使用 | 禁止的替代做法 |
| --- | --- | --- |
| 请求、响应、文件下载 | `$req`、`json()`、`response()`、`D()` 映射 | 超全局输入、手工 Header/echo 拼 HTTP |
| 外部输入验证 | `validator()` / `VD()` 或 AutoForm `data` 规则 | 散落正则、类型判断代替验证器 |
| 标准 CRUD、列表、分页 | `$req->AF()` / AutoForm | 每个接口重写一套 |
| AutoForm 不适合的查询/事务 | `SDB()` | 自建数据库连接/查询层 |
| SDB 无法合理表达的复杂 SQL/驱动能力 | `DB()` / `database()`，记录具体缺口 | 因为熟悉而直接用 PDO、mysqli |
| 外部 HTTP、采集、下载 | `curl()` / `curl(true)` | 原生 cURL、Guzzle、URL 文件流、shell 网络命令 |
| 缓存、会话、鉴权、验证码 | 框架 Cache、Session、Token、Captcha/SMS | 自制文件缓存、JWT、验证码 |
| 异步工作 | 既有执行机制；选型匹配时用框架 Queue | HTTP 内长任务、未经核实另建第二套队列 |
| 配置 | `rcEnv()` 与 `config/*.php` | 业务代码硬编码主机、密码、路径、进程数 |
| 数据库支持层注册、连接初始化 | 框架生命周期与所属进程 `bootstrap` 配置 | 模型、控制器、任务或应用 bootstrap 手动 `Medoo::start()` / `Think::start()` / `Laravel::start()` |

- 标准 CRUD 用 AutoForm；原子任务认领、批量事务等不必硬塞成表单操作，按能力下沉到 SDB/DB，仍不另建 PDO 层。
- 原生 PHP 用于控制流、转换、领域算法是正常用法。框架内部使用 PDO 不等于业务可以另开 PDO 连接；独立 PHP 测试可用原生 PHP 客户端核对，但不得被生产代码引用，也不放宽测试语言和数据库生命周期约束。
- 数据库未就绪先查 `config/db.php`、实际 bootstrap 和进程启动顺序，修正配置并重启所属进程；禁止在业务中补 `Medoo::start()`、适配器别名 `::start()`、`ensureDatabase()` 或捕获异常后重启支持层。应用建表/迁移不等于初始化框架连接，细节见 [data-access.md](references/data-access.md)。
- 验证不等于授权；合法 ID 仍要检查用户/租户、资源归属与操作权限。
- `json_encode()` 用于存储或签名、正则用于领域解析并非绕过框架，不能按关键词一刀切替换。
- SQLite 和 file cache 不限于开发；Linux 不等于必须 Redis/MySQL。尊重已选后端，验证原子操作和并发能力，不为“增强”强加依赖或承诺未经测试的驱动兼容。
- 当前内置 Queue 的 Redis 依赖见组件文档。无 Redis 部署不能假装 Queue 有 SQLite 驱动，也不能擅自引入 Redis；确认能力缺口后复用既有调度器，必要时用框架进程与数据层实现最小业务调度。
- 第三方包只补真实能力缺口或明确选型，先查现有 Composer 依赖；不得因熟悉而引入与框架重叠的 SDK/组件。

## 文件与抽象边界

- **先确定职责再建文件。** 控制器进 `apps/<app>/controller/`；模型、领域/业务对象进 `model/`；应用启动、迁移、HTTP 协作进对应 `bootstrap/`、`database/`、`http/`。目录名字不代表可以自动创建整套空层级。
- **中间件是固定例外。** 实现统一放 `support/middleware/`，通过 `config/middleware.php` 分配作用范围，不创建 `apps/<app>/middleware/`。
- **单应用不提到全局。** 只有真实跨应用共享、产品级基础设施或独立进程能力才放其他 `support/*`。不能因类名是 Bootstrap/Database/Service 或“以后可能复用”就提升；应用 Bootstrap 只装入所属 APP 组。共享对象较多时按稳定领域分目录与命名空间，不平铺堆积。
- **不为小方法造 Service。** 无状态公共小方法优先复用 `apps/functions.php`；额外函数文件登记 `config/autoload.php`，不零散 `require`。有领域流程、依赖或事务边界才建 Service；不把这类职责反塞全局函数。
- **生产文件与辅助文件分开。** 配置、视图、公开资源进入 `config/`、`view/`、`public/`。辅助测试、脚本、SQL、笔记和生成物默认进 `data/tests/`、`data/scripts/`、`data/sql/`、`data/docs/`、`data/generated/`，不散落根目录、`tools/` 或任意 `support/*`。用户本次明确指定的位置优先，例外不扩大。
- **根级 `scripts/` 不作为新功能入口。** 它是可能移除的兼容目录，只有明确维护已有传统脚本时才写入；交付操作优先 `php index.php interact`。
- **代码根和外置数据根不互换。** `base_path()` 定位代码/内置资源，打包后可能在 PHAR 内；`phar_path()` 定位可执行文件旁的外置数据。不要从当前工作目录推导路径。
- **持久数据不放代码或缓存目录。** 资料用 `phar_path() . '/data'`；文件数据库及 `-wal`、`-shm` 用其 `database/` 子目录。`apps/<app>/database/`、`support/database/` 仅放迁移和基础设施代码。目录安全递归创建；已有数据迁移单独确认。
- **`runtime/` 可清理，`data/` 不随清缓存、重启或升级整体删除。** 只读内置模板与可编辑运行数据分开；打包种子资源不能只存在于默认排除的开发目录。
- **`vendor/` 默认只读。** 明确授权框架维护及目标包时，才可作最小修改，附针对性测试和升级说明，不借机重写组件或改其他依赖。
- **维护性优先。** 源码正常格式化、名称表达职责；新增/修改类、方法、公共函数说明用途与契约，公开接口写清非显而易见的参数、返回值和异常。注释解释原因，不机械复述代码。

目录判断细节以 [project-workflow.md](references/project-workflow.md) 为准。不要为了满足一条目录规范而擅自重排整个已有项目。

## 常驻与多进程底线

- Request、用户、Session 等请求上下文不保存在常驻静态属性、单例、控制器/中间件字段或延迟闭包。进程内缓存不是跨 Worker 真相源。
- Workerman 依赖框架生命周期清理；Swoole 请求包装和依赖还需协程隔离。Windows 成功不能证明 Linux 多 Worker 无竞争。
- HTTP 应用默认主 APP；需要独立端口/资源则 `type=app` 加 `bind_process`。绑定组不可用不回退主 APP；不同应用归属不能靠同端口 `reusePort` 分流。
- 队列、定时器、批量计算用普通自定义进程，不伪装 APP。新建管理控制台静态应用独立 APP 组，使用框架 Token 鉴权；具体规则见 Pear 技能。
- 新建静态应用默认显式启用静态服务和有界预加载；纯静态站设 `static_only`。内存、大资源或高变更频率不适合预加载时说明取舍，不盲目全量预热。
- Worker 数量依据 CPU、单 Worker 峰值内存、IO、数据库写入和外部限额测量；不要把某个项目的“每核 N 进程”变成框架常量。
- 只有涉及可恢复后台流程时才应用 [durable-tasks.md](references/durable-tasks.md)；这是业务实现约束，不代表框架自动提供整套任务状态机。

## 实现与验收

1. 完成最小垂直链路：配置 → 入口 → 验证/授权 → 框架组件 → 持久结果 → 响应/界面。简单功能不预设新架构。
2. 修复先复现；重构先锁定输入输出、权限和副作用。优化不能偷偷改业务阈值、排序、结果规则或计费含义；不长期堆叠新旧路径和无要求的兼容层。
3. **项目测试只能用 PHP。** 单元、集成、接口冒烟、并发、测试数据生成、诊断与断言均用 PHP；禁止 Python/`py`/pytest/requests 等非 PHP 测试及 PHP/shell 转调规避。使用 `php -l`、`php data/tests/<test>.php` 或已安装的 PHP 测试框架；没有 PHP 就说明环境缺口，不以 Python 代测。浏览器工具可检查实际页面，不据此新增非 PHP 测试套件。并发功能测多个身份、重试和重启，具体见 [quality-and-performance.md](references/quality-and-performance.md)。
4. 用 `php .agents/skills/rcmaker-development/scripts/audit-framework-usage.php apps support` 辅助检查，包含数据库支持类 `::start()` 的直接调用及常见导入别名。它是启发式线索，不是语义证明，不能证明测试语言合规或识别所有动态调用：先审本次改动与实际执行命令，区分真正绕过、合法用途和误报，不为清零结果扩大重构。零命中也不代表验收通过。
5. 配置、预加载或进程拓扑变化先判断 reload 还是完整 stop/start，再按已获授权操作；不能擅自重启正在运行的任务。核对实际服务返回的资源，不仅检查磁盘文件。
6. 按 [quality-and-performance.md](references/quality-and-performance.md) 选择验收层级，报告通过、未验证和需要用户执行的步骤。UI 验证真实页面，后台验证实际 Worker，打包验证脱离源码目录运行；语法通过不等于业务闭环。

本 DevKit 仅维护 `.agents/doc/` 本地文档快照，不假设目标项目有 `official/doc/`。维护技能时保持安装布局和引用有效；保留项目自定义规则，不把历史项目的账号、地址、业务参数或专属辅助类写成框架事实。
