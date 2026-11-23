---
name: rcmaker-development
description: Develop, debug, or deliver runchance/rcmaker-php applications. Covers apps and support layouts, business functions and models, framework APIs, workers, PHP tests, and CLI or Desktop builds.
---

# rcmaker 项目开发

这份 Skill 用于统一包 `runchance/rcmaker-php`（PHP `>=8.5.12`），不用于已停止维护的独立项目壳或 `rcmaker-framework`。项目继续使用 PHP、Composer 和现有依赖；框架负责运行时与组件适配，业务代码不需要再造路由、认证或数据库初始化层。

## 动手前

1. 先确认当前项目、Git 改动、已有实现和部署方式。保留用户文件，不把别的项目经验套作当前项目的约束。
2. 有 `PROJECT_CONTEXT.md` 时先读并核对现状。开始实质开发但文件不存在时创建；在关键改动、验证和交接时更新，记录决策、实际结果及下一步，不存密钥、聊天原文或推理。
3. 从下表进入本次需要的参考。需要找对应的框架组件时，查 [framework-capabilities.md](references/framework-capabilities.md) 的相关项。方法签名或生命周期不清楚时再查当前安装版本的源码。
4. 先确定最短链路：输入与鉴权 → 已有框架能力 → 持久结果 → 响应。确实缺少能力时才补适配，避免平行实现。

当前框架新项目通过 `composer require runchance/rcmaker-php` 初始化。实际生成的 `.env` 很小，完整参考在 `.env.example`；不为了“补全配置”自动开启外部数据库或 Redis。详细规则见 [项目初始化](../../doc/md/project-init.md)。

## 按任务查阅

| 任务 | 参考 |
| --- | --- |
| 创建应用、业务函数和模型、公共 support、测试与日志归属 | [project-layout.md](references/project-layout.md) |
| 控制器、路由、中间件与响应 | [project-workflow.md](references/project-workflow.md) |
| 请求/响应、常用助手与错误契约 | `.agents/doc/md/reference/api-contracts.md`，再看对应组件手册 |
| AutoForm、SDB、原生数据库、事务 | [data-access.md](references/data-access.md) |
| Token、缓存、Curl、验证码、邮件等 | [components.md](references/components.md) |
| 多应用、进程、预加载、Windows | [runtime-and-processes.md](references/runtime-and-processes.md) |
| 可恢复任务、重试和取消 | [durable-tasks.md](references/durable-tasks.md) |
| 性能、安全、重构和测试策略 | [quality-and-performance.md](references/quality-and-performance.md) |
| 启动、网络和运行故障 | [diagnostics.md](references/diagnostics.md) |
| CLI、Desktop、PHAR 与源码保护 | [delivery.md](references/delivery.md) |
| 获授权的框架本体维护 | [framework-internals.md](references/framework-internals.md) |
| 前端、页面或管理控制台 | [frontend-development](../frontend-development/SKILL.md) |
| 其他文档位置 | [documentation-map.md](references/documentation-map.md) |

**前端不设固定栈。** 维护已有 Vue、React、Layui 或其他页面时沿用项目技术；新建界面按产品需求选型。只有已使用或明确指定 Pear Admin 时才调用 [pear-admin-product-ui](../pear-admin-product-ui/SKILL.md)。

### 从请求开始

- **新增业务。** 找到所属应用和路由，按 [目录约定](references/project-layout.md) 选择文件位置。把输入与权限留在控制器，业务函数或类放到所属 `model/`。用 `data/tests/` 的 PHP 用例验证新行为。
- **打包现有项目。** 先确定 CLI 或 Desktop、目标系统与架构，再查 [交付步骤](references/delivery.md)。Desktop 还要确认静态首页的 URL、输出文件和目标 WebView。记录实际产物路径和目标机验证结果。

## 选择框架组件

| 需求 | 使用 | 特别注意 |
| --- | --- | --- |
| 输入、输出、下载 | `$req` 和框架响应映射 | 不在业务中手写响应 Header 或直接读取未校验超全局 |
| 外部输入校验 | Validator 或 AutoForm 规则 | 校验不代替身份与资源归属检查 |
| CRUD、查询、分页 | 标准操作用 AutoForm；复杂条件用 SDB，必要时才用 DB | 查询对象有可变状态；不能跨请求共享 |
| 数据库连接初始化 | `config/bootstrap.php` 或所属进程组的 bootstrap | 控制器、模型、任务不得直接调用 Medoo / Think / Laravel 支持类 `::start()` |
| 外部 HTTP 与下载 | `curl()`、`curl(true)` | 客户端重复使用时要处理 Header、Cookie 与资源释放 |
| Token、Session、缓存、队列 | 对应框架组件 | 遵守 guard、驱动及一致性边界；队列没有持久 ACK |
| 配置 | `config/*.php` 和 `rcEnv()` | 修改配置后按运行模式重启，避免在请求热路径解析环境文件 |

PHP 仍正常用于业务算法、数据转换、控制流及领域正则；上述要求是避免绕开**已有框架能力**，不是禁止 PHP 本身。SQLite/File 可用于生产，是否切换外部数据库或 Redis 由负载、备份和运维需求决定。

## 常驻进程与目录

- Request、用户、Session、可变查询和事务状态不能存入长期单例、控制器或中间件实例、静态字段及延迟闭包。Workerman 按连接复用请求包装时必须清理；Swoole 还需注意协程隔离。
- 普通 HTTP 应用走主 APP。需要独立端口、Worker 数量或重启边界时才配置 `type=app` 与 `bind_process`，绑定应用不回退主组；不可让不同归属的组共用端口靠 `reusePort` 分流。
- 队列、定时任务和其他协议用普通自定义进程。静态应用显式设置 `enable_static_file`；`static_only` 只用于纯静态站，预加载需有体积与更新预算。
- 应用专属业务函数、普通类和 ORM 模型放 `apps/<app>/model/`。实际跨应用共用的业务代码放 `support/model/`。类走 Composer，独立函数文件登记到全局或进程的 `autoload`。
- 中间件统一放 `support/middleware/`。测试、夹具和诊断脚本放 `data/tests/`，日志放 `runtime_path() . '/logs'`，持久数据从 `phar_path() . '/data'` 定位。完整选择规则见 [项目目录与文件约定](references/project-layout.md)。
- 普通项目开发时 `vendor/` 只读；只有开发者明确授权维护指定框架包，才允许定点修改。不得因为修复一个页面而顺带改变生产进程、密钥或其他服务。

## 验证与交接

**项目测试和测试夹具只使用 PHP。** 用 `php -l`、现有 PHP 测试工具和 `php data/tests/<name>.php`；不得为测试创建 Python/pytest/其他语言的替代套件。浏览器可以检查真实页面，但不因此编写非 PHP 测试程序。

根据改动风险检查实际请求、不同身份、Keep-Alive、不同进程组、异常与回滚；需要时验证 Linux/Windows 差异及脱离源码的二进制。已有辅助审查脚本 `.agents/skills/rcmaker-development/scripts/audit-framework-usage.php` 只给出线索，不代替语义检查和运行测试。

修复先复现，重构先锁定行为。性能对比应使用同机、同响应和多轮采样，报告错误率与尾延迟，不能以一次空接口 RPS 证明业务性能。更新项目上下文，区分已验证、未验证与需要部署验证的事项。
