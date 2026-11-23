# rcmaker AI DevKit

**rcmaker 的开发规范、组件索引和本地操作手册。**

[中文](#中文说明) · [English](#english)

rcmaker AI DevKit 面向 [RCMAKER PHP](https://github.com/runchance/rcmaker-php) 统一框架包，提供可随项目安装的开发规则、专项 Skill 和本地手册。它让开发工具直接查阅当前框架能力、遵循应用与进程边界，避免重复实现已有组件。前端技术不做固定选择，已有项目优先沿用自己的界面体系。

它只参与开发，不影响项目运行，也不会进入 rcmaker 默认的二进制交付产物。

## 中文说明

### 它解决什么问题

通用 AI 知道 PHP，却不一定了解当前版本的 rcmaker。缺少项目约束时，AI 很容易自行实现 JSON 响应、参数校验、数据库访问、HTTP 抓取、JWT、缓存和分页，既浪费框架能力，也可能在常驻内存、多进程或二进制运行环境中留下隐患。

rcmaker AI DevKit 为 AI 提供一套随项目分发的开发上下文：

- 开发前先检索框架文档、项目用法和当前框架源码，不猜 API。
- 请求与响应使用 rcmaker Request/Response 能力。
- 输入校验必须使用 Validator 或 AutoForm 验证规则。
- 标准 CRUD、列表和分页使用 AutoForm；普通数据库操作使用 `SDB()`；只有复杂 SQL 才使用 `DB()`。
- 数据抓取、外部 API、下载和并发请求统一使用框架 `curl()`。
- 正确处理多应用、APP 进程组、静态应用、静态预加载和独立资源配置。
- Windows 开发代码兼容 Linux 多进程生产环境，以及可切换的 SQLite、MySQL、PostgreSQL、file cache 和 Redis。
- AI 创建的测试、脚本、SQL、内部文档和生成文件统一归入 `data/`，不污染项目根目录。
- 开发期间维护根目录 `PROJECT_CONTEXT.md`，记录进度、决策、验证和下一步，更换模型或会话后可继续开发。
- SQLite 等文件型数据库统一使用 `phar_path() . '/data/database'`，兼容源码和独立二进制运行。
- 代码保持正常格式、清晰命名和必要说明，方便开发人员阅读与审查。
- 普通项目开发不修改 `vendor/`；只有开发人员明确授权的框架维护任务才允许例外。

### 内置内容

| 内容 | 作用 |
| --- | --- |
| `AGENTS.md` | 通用项目级 AI 开发入口 |
| `.agents/skills/rcmaker-development/` | rcmaker 开发、调试、优化和交付 Skill |
| `.agents/skills/frontend-development/` | 技术中立的界面开发、交互规范和静态交付 |
| `.agents/skills/pear-admin-product-ui/` | 已有 Pear Admin/Layui 项目或明确选用时的专项 Skill |
| `.agents/doc/` | 当前 rcmaker-php 本地文档快照 |
| `.agents/rcmaker-ai-devkit.json` | AI DevKit 版本、发布标签和兼容版本信息 |
| `CLAUDE.md` | Claude Code 项目入口 |
| `GEMINI.md` | Gemini CLI 项目入口 |
| `.github/copilot-instructions.md` | GitHub Copilot 项目规则 |
| `.cursor/rules/rcmaker.mdc` | Cursor 项目规则 |

开发模型可以从 [项目目录与文件约定](.agents/skills/rcmaker-development/references/project-layout.md) 直接查应用、公共代码、普通函数、ORM、测试与日志的位置。构建 rcmaker v1.1.0 的桌面程序时，使用 [本地桌面手册](.agents/doc/md/desktop.md) 核对静态首页、目标平台和交付目录。

### 安装

用于 PHP 8.5.12 或更高版本、已初始化的 `runchance/rcmaker-php` 项目。还没有项目时，先按[项目初始化](https://rcmaker.runchance.com/doc/#/md/project-init)执行 Composer 安装和初始化，不另下载旧项目壳。

在项目根目录执行：

```shell
php index.php interact
```

在交互菜单中选择“安装或更新 rcmaker AI DevKit”。工具会下载最新 Release、校验安装包，并在覆盖同名文件前备份原文件。安装完成后，`AGENTS.md`、`.agents/` 及对应 AI 工具入口会出现在项目根目录，交互首页也会显示已安装版本。

#### 使用 Release ZIP

如果 GitHub 无法在线下载，请从 [GitHub Releases](https://github.com/runchance/rcmaker-ai-devkit/releases) 下载专门生成的 `rcmaker-ai-devkit.zip`，将压缩包原样放到 rcmaker 项目根目录，再运行 `php index.php interact`。工具检测到根目录离线包后会直接安装，不再访问网络。

> 请勿使用 GitHub 仓库页面的 **Code -> Download ZIP** 或 Release 自动附带的 Source code 压缩包。源码压缩包包含仓库 `README.md` 和外层目录，不是可安装包。`README.md` 只用于 GitHub 项目首页，发布的 `rcmaker-ai-devkit.zip` 不得包含它，以免覆盖 rcmaker 项目自己的 README。

ZIP 根层应直接包含以下内容，不应再套一层版本目录：

```text
.agents/
.cursor/
.github/
AGENTS.md
CLAUDE.md
GEMINI.md
```

Release ZIP 也不应包含仓库维护文件、发布脚本或额外的外层目录。`interact` 只下载并解压这个专用资产，不使用 GitHub 自动生成的源码压缩包。

> 需要手工安装时，也应先确认项目已使用 `runchance/rcmaker-php`。Windows 用户应确认隐藏目录 `.agents`、`.cursor` 和 `.github` 已完整解压，并在更新前保留项目自定义规则；不要把手工安装当成旧框架迁移。

#### 发布新版本

仓库内的 `.github/workflows/release.yml` 会在推送 `v*` 标签时自动生成 `rcmaker-ai-devkit.zip` 和 `SHA256SUMS`，检查安装包根目录后创建 GitHub Release：

```shell
git tag v1.0.0
git push origin v1.0.0
```

工作流按允许列表打包，不会把仓库根目录 `README.md` 或发布工作流放入安装包。

发布前会检查本地手册的 Markdown 链接。维护 DevKit 时可先运行：

```shell
php .agents/skills/rcmaker-development/scripts/verify-documentation.php .agents/doc
```

同时维护框架本地官网副本和 DevKit 文档快照时，从 `rcmaker-php` 工作目录执行：

```shell
php agent/.agents/skills/rcmaker-development/scripts/verify-documentation.php official/doc agent/.agents/doc
```

这会对照两套 Markdown、SVG、CSS 与页面文件的 SHA-256；正常的文档更新必须同时同步到两处。校验器只读文件，不会覆盖项目文档。

发布工作流会把标签版本写入 `.agents/rcmaker-ai-devkit.json`。例如推送 `v1.0.0` 后，安装包中的 `version` 为 `1.0.0`；rcmaker `interact` 可读取该文件显示当前已安装的 AI DevKit 版本。源码仓库中的 `0.0.0-dev` 只表示尚未打包的开发版本。

清单中的 `framework_package` 和 `php_minimum` 标明当前目标包与最低 PHP。`rcmaker_major: 3` 是安装器已有的兼容协议标识，保留以兼容当前安装器，不表示新 Composer 包仍使用旧 V3 项目壳。

### 开始使用

安装后直接在支持的 AI 编程工具中打开 rcmaker 项目并提出开发需求。入口文件会引导 AI 读取对应 Skill、本地文档和当前项目源码。

AI 开始实质开发时会在目标项目创建或读取 `./PROJECT_CONTEXT.md`，开发中和交接前持续更新。它是根目录文档的明确例外，不随通用安装包分发，不覆盖项目已有上下文，也不进入默认二进制构建；其他辅助文档仍放 `data/docs/`。

对于不会自动读取项目规则的模型，可以在首次对话中说明：

```text
开发前先阅读并严格遵守项目根目录 AGENTS.md，随后读取任务对应的 rcmaker Skill 和 .agents/doc 文档。
```

### 支持的开发工具

| 工具 | 入口 |
| --- | --- |
| Codex 及支持 AGENTS.md 的 Agent | `AGENTS.md`、`.agents/skills/` |
| Claude Code | `CLAUDE.md` |
| Gemini CLI | `GEMINI.md` |
| GitHub Copilot | `.github/copilot-instructions.md` |
| Cursor | `.cursor/rules/rcmaker.mdc` |
| DeepSeek 或其他模型 | 由所在 IDE 读取项目规则，或在对话中明确要求先读 `AGENTS.md` |

### 使用边界

- 本项目面向 `runchance/rcmaker-php`；旧分离包需先按迁移文档核对，不混用旧项目壳的安装方式和 API。
- `.env` 保持最小，完整选项只在 `.env.example` 查阅；二进制完整打包默认不变，按需组件选择保存到 `config/build.php`。
- `.agents/doc/` 是本地文档快照；接口存在差异时，以目标项目当前安装的框架源码为准。
- Agent 不替代开发人员审查，也不会自动授予数据库、部署、生产环境或框架源码修改权限。
- 项目自己的补充规则可以继续写入 `AGENTS.md`，但不要删除 rcmaker Skill 入口。

### 相关项目

- RCMAKER PHP：<https://github.com/runchance/rcmaker-php>
- 官方网站：<https://rcmaker.runchance.com>
- 使用文档：<https://rcmaker.runchance.com/doc/>

---

## English

**Teach AI to build with rcmaker, instead of treating it as a generic PHP project.**

rcmaker AI DevKit is a project-level AI development toolkit for the unified [RCMAKER PHP](https://github.com/runchance/rcmaker-php) package. It combines project instructions, reusable skills, multi-agent entry points, and local framework documentation so coding agents can reuse native capabilities and work safely with long-running processes, multiple applications, process groups, static preload, and standalone delivery.

The package is used during development only. It does not affect application runtime and is excluded from rcmaker's default binary build output.

### What it provides

- Framework capability discovery before implementation; agents must not guess APIs.
- Native rcmaker Request, Response, Validator, AutoForm, SDB, DB, Cache, Session, Token, Queue, and Curl usage rules.
- A strict data-access order: AutoForm for standard CRUD, lists, and pagination; `SDB()` for ordinary database operations; `DB()` only for genuinely complex SQL.
- Framework `curl()` for scraping, external APIs, downloads, and concurrent requests.
- Multi-application, APP process-group, static-application, and static-preload guidance.
- Windows development compatibility with Linux multi-process production deployments and configurable database/cache drivers.
- Clear file placement rules for application code and AI-created tests, scripts, SQL, documents, and generated artifacts.
- A shared root `PROJECT_CONTEXT.md`, read before resuming and updated during development, to carry progress, decisions, verification and next steps across models and sessions. It belongs to the target project, is not shipped or overwritten by the generic DevKit, and is excluded from default binary builds.
- `phar_path() . '/data/database'` for SQLite and other runtime file databases, keeping source and packaged execution consistent.
- Human-readable code, documentation requirements, and review-friendly implementation rules.
- Read-only `vendor/` behavior for normal application work, with narrowly scoped framework-maintenance exceptions only when explicitly authorized.

### Included integrations

| Tool or content | Entry point |
| --- | --- |
| AGENTS-aware coding agents | `AGENTS.md` |
| rcmaker development Skill | `.agents/skills/rcmaker-development/` |
| Frontend development Skill | `.agents/skills/frontend-development/` |
| Optional Pear Admin Skill | `.agents/skills/pear-admin-product-ui/` |
| Current rcmaker-php documentation | `.agents/doc/` |
| Installed AI DevKit version manifest | `.agents/rcmaker-ai-devkit.json` |
| Claude Code | `CLAUDE.md` |
| Gemini CLI | `GEMINI.md` |
| GitHub Copilot | `.github/copilot-instructions.md` |
| Cursor | `.cursor/rules/rcmaker.mdc` |

### Installation

Use an initialized `runchance/rcmaker-php` project with PHP 8.5.12 or newer. If you do not have a project yet, follow [Project Initialization](https://rcmaker.runchance.com/doc/#/md/project-init.en) first. Run the interactive tool from that project's root:

```shell
php index.php interact
```

Select **Install or update rcmaker AI DevKit**. The tool downloads and validates the latest release, backs up conflicting files, and displays the installed version on subsequent launches.

#### Release ZIP

If the online download is unavailable, download the purpose-built `rcmaker-ai-devkit.zip` asset from [GitHub Releases](https://github.com/runchance/rcmaker-ai-devkit/releases), place the ZIP itself in the rcmaker project root, and run `php index.php interact` again. The tool detects the offline package and installs it without a network request.

> Do not use **Code -> Download ZIP** or the automatically generated Source code archives. Those archives include the repository `README.md` and an outer directory, so they are not installable payloads. `README.md` is for the GitHub project page only and must not be included in `rcmaker-ai-devkit.zip`, where it could overwrite the rcmaker project's own README.

The ZIP root must directly contain:

```text
.agents/
.cursor/
.github/
AGENTS.md
CLAUDE.md
GEMINI.md
```

The release ZIP must not contain repository maintenance files, release scripts, or an additional top-level directory. The rcmaker `interact` flow should download this dedicated release asset rather than a GitHub-generated source archive.

For manual installation, first confirm the project uses `runchance/rcmaker-php`. Extract the hidden directories completely and preserve project-specific instructions. Installing the DevKit does not migrate an old framework.

#### Publishing a release

`.github/workflows/release.yml` builds `rcmaker-ai-devkit.zip` and `SHA256SUMS` whenever a `v*` tag is pushed. It validates the package root and then creates the GitHub Release:

```shell
git tag v1.0.0
git push origin v1.0.0
```

The workflow packages an explicit allowlist, so the repository root `README.md` and the release workflow are not included in the installable ZIP.

The release workflow writes the tag version into `.agents/rcmaker-ai-devkit.json`. For example, a `v1.0.0` tag produces an installed `version` of `1.0.0`. The rcmaker `interact` command can read this manifest to display the installed AI DevKit version. The source value `0.0.0-dev` identifies an unpackaged development checkout.

`framework_package` and `php_minimum` identify the current target. The existing installer still requires `rcmaker_major: 3` as a compatibility-protocol marker; it does not mean the unified package uses the retired V3 shell.

### Usage

Open the installed rcmaker project in a supported coding agent and describe the feature you want to build. The project entry files direct the agent to the relevant Skill, local framework documentation, and current project source.

For tools that do not automatically load project instructions, begin with:

```text
Before implementation, read and strictly follow the root AGENTS.md, then load the task-specific rcmaker Skill and matching .agents/doc pages.
```

### Compatibility and scope

- Built for `runchance/rcmaker-php` on PHP >= 8.5.12; migrate split-package projects explicitly instead of reusing their scaffolding instructions.
- Keep `.env` minimal and use `.env.example` as reference. Full binary packaging remains the default; optional component choices are saved to `config/build.php`.
- `.agents/doc/` is a bundled documentation snapshot. When behavior differs, the framework source installed in the target project is authoritative.
- This package does not replace developer review or grant permission to modify databases, production systems, deployments, or framework source.
- Project-specific instructions may be added to `AGENTS.md`, but the rcmaker Skill entry must remain available.

### Links

- RCMAKER PHP: <https://github.com/runchance/rcmaker-php>
- Website: <https://rcmaker.runchance.com>
- Documentation: <https://rcmaker.runchance.com/doc/>
