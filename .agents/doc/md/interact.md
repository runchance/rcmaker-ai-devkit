# 交互式项目工具

rcmaker 内置跨平台交互式控制台，可以通过逐级菜单完成二进制构建、PHP 与静态资源加密、Linux 服务注册、Token 签名密钥生成和 AI DevKit 管理。日常使用不需要记忆脚本参数。

本页用于已有应用的交付操作。新建项目还没有 `index.php` 时，先按[项目初始化](md/project-init.md)安装并生成入口；旧包切换见[迁移步骤](md/migration.md)。

```shell
php index.php interact
```

> **重要：**
> `interact` 是构建、加密、服务管理、签名密钥和 AI DevKit 管理的推荐入口，由框架内的 `RC\Cli` 类独立实现，不会调用或包含 `scripts/*.php`。传统脚本只作为兼容备选，随时可能删除；新项目和新自动化流程不应依赖 `scripts/*.php`。

## 主菜单

启动后显示以下功能：

```text
1. 构建二进制可执行文件
2. 加密 PHP 文件或目录
3. 注册或移除 Linux systemd 服务
4. 生成 Token 签名密钥对
5. 安装或更新 rcmaker AI DevKit
6. 加密静态应用资源
7. 退出
```

输入编号并按 Enter 进入对应功能。提示中方括号内是默认值，直接按 Enter 即可采用。

选择 `6` 可单独加密静态应用资源，访问与预加载时由框架透明解密。该入口会按确认后的输出路径处理文件；如果只需要交付包加密、开发目录继续保持明文，直接在构建菜单中开启静态资源加密。详细说明见[静态资源加密](md/static-encryption.md)。`7` 为退出，位于菜单最后，也是默认选择；输入 `q` 或 `0` 同样可退出。

rcmaker 会在终端支持 ANSI 时自动启用颜色；输出重定向到文件时会自动关闭颜色。也可以显式控制：

```shell
RCMAKER_COLOR=always php index.php interact
RCMAKER_COLOR=never php index.php interact
NO_COLOR=1 php index.php interact
```

## 构建二进制程序

选择 `1` 后，首次打包进入选项向导；首次成功打包后会在项目 `config/build.conf` 保存完整打包选项。再次进入时先询问是否使用上次配置，选“是”直接构建，选“否”重新进入向导。取消或构建失败会保留上次成功的选项；配置损坏时会提示重新设置。

构建统一使用 PHP 8.6，向导不再显示 PHP 版本选择。CLI 不启用 PHP 源码加密时自动使用官方 origin 运行时，PHP 源码加密或 Desktop 使用 RCMAKER 扩展运行时；静态资源加密不影响判断。向导包含以下设置：

| 配置 | 默认值 | 说明 |
| --- | --- | --- |
| 运行模式 | CLI | Desktop 模式把选定的静态应用打开在原生 WebView 窗口中 |
| 目标操作系统 | `auto` | 自动识别，也可选择 Linux、macOS、Windows |
| 目标架构 | `auto` | 自动识别，也可选择 `x86_64`、`aarch64` |
| 本地 Micro SFX | 空 | CLI、Desktop 均支持；填写已有的目标平台 Micro 文件路径，留空则使用运行时仓库 |
| 打包方式 | 完整 | 可切换按需打包，选择 PDF、拼音、Excel、验证码、模板引擎、邮件和二维码；确认后保存到 `config/build.php` |
| 额外排除路径 | 空 | 在默认排除规则之外继续排除文件或目录，多个路径用英文逗号分隔 |
| 源码加密 | 否 | 启用后使用构建机平台对应的 `rcmakerbeast` |
| 包内静态资源加密 | 是 | 找到静态目录时询问，与 PHP 源码加密互不依赖，仅处理私有构建副本 |
| 静态应用与后缀 | 全部 | 默认全部应用、全部静态文件，可选择应用或指定后缀；重叠目录须一起选择 |
| 静态加密算法 | AES-256-GCM | 也可选择需要 sodium 的 XChaCha20-Poly1305 |
| 自定义 INI | 空 | 可以输入 ini 内容，也可以填写 `.ini` 文件路径 |

确认后由框架内的 `RC\Cli\BuildBinary` 执行构建：

| 目标平台 | CLI | Desktop |
| --- | --- | --- |
| Linux（`x86_64`、`aarch64`） | `build/rcmaker.bin` | `build/rcmaker-desktop.bin` |
| macOS（`x86_64`、`aarch64`） | `build/rcmaker.bin` | `build/rcmaker-desktop.app` 和 `build/rcmaker-desktop.bin` |
| Windows（`x86_64`） | `build/rcmaker.exe` | `build/rcmaker-desktop.exe` |

框架会自动处理 `phar.readonly=0`，不需要修改系统 `php.ini`。构建过程会校验平台、架构、Phar 入口和下载 ZIP 的内部文件名。

构建默认 PHP 8.6，填写本地 `micro.sfx` 路径即可指定匹配的目标运行时；构建器检查文件的平台和架构。程序化构建可使用 `BuildBinary::execute()` 的 `micro-sfx => '/绝对路径/micro.sfx'` 选项。远端下载返回 HTTP 404 时，请先升级最新版 RCMAKER 框架。

选择 Desktop 后，菜单会让你指定窗口首页。框架会用目标平台的 Micro 打包，并在静态页面就绪后打开窗口。应用配置、平台依赖和启动故障排查见 [打包桌面应用](md/desktop.md)。

首次默认完整打包；首次成功后 `config/build.conf` 保存本次模式、平台与架构、组件、Micro 路径、排除、PHP/静态资源加密及 INI 等完整选项。该构建配置保存在源码项目中，不进入 PHAR。再次构建可选择沿用或重新配置，沿用时静态应用目录和密钥依项目当前配置重新读取。组件选择仍由 `config/build.php` 管理，按需打包会保留共享依赖，不删除业务安装的 Composer 包。详见 [按需打包与体积精简](md/build-components.md)。

源码可以保持明文，直接构建加密静态资源的二进制；也可以沿用菜单 `6`，先单独加密目录。构建会认证已有密文并在副本中重新加密，不改原资源和原配置。包内专用 `config/static_assets_build.php` 保存本次配置与密钥绑定，仅在 PHAR 中生效；不要手工放回源码项目。路径、端口和预加载设置仍沿用原配置。PHP 文件不作为静态资源加密，原有 PHP 入口和 `enable_static_php` 行为保留；需要保护 PHP 使用独立的“源码加密”选项。

加密不等于浏览器防复制。关闭 PHP 源码加密时，包内密钥配置仍可被读取；需要一并保护 PHP 和密钥配置时同时开启源码加密。预加载命中不再逐请求解密；未预加载文件会产生额外开销，应按实际资源配置预加载后缀与时间预算。项目外部静态目录、被排除目录和目录联接不能自动嵌入；请关闭该选项或先整理为项目内普通静态目录。程序化 `BuildBinary::execute()` 未传 `static-encryption` 时仍保持旧行为，不自动启用。

> **扩展跟随目标 Micro，不跟随构建机 PHP。**构建不会自动补装扩展。使用 PostgreSQL 等可选数据库时，先确认目标运行时包含对应 PDO 驱动；例如 `pgsql` 不能代替 `pdo_pgsql`。在目标程序中执行实际数据库用例后再交付，不能仅凭构建成功判断运行环境完整。

独立程序不带参数时默认按前台 `start` 启动：

```shell
# Linux / macOS
./build/rcmaker.bin

# 需要后台运行时仍可显式传参
./build/rcmaker.bin start -d
```

Windows 可以直接双击 `build/rcmaker.exe`，也可以在终端运行 `build\rcmaker.exe`，两种方式都等同于 `build\rcmaker.exe start`。框架会在 Windows 独立程序输出 Banner 前把进程代码页切换为 UTF-8，中文配置无需转成 GBK。

> **重要：**
> 所有目标平台的 Phar Stub 都使用 `index.php`。Windows 启动与子进程管理由框架内的 `RC\Cli\WindowsRuntime` 接管，构建器默认排除已废弃的 `windows.php`，因此更新框架包即可同步 Windows 启动逻辑。

> **说明：**
> Windows AArch64 暂未提供。源码加密使用构建机平台和架构对应的 `rcmakerbeast`，加密载荷本身不区分平台；Micro SFX 按目标平台和架构选择，因此启用加密后也可以跨平台、跨架构构建。

构建器默认只收集运行所需内容，以下文件不会进入单文件程序：

- 普通 Markdown、reStructuredText 和源码映射文件：`*.md`、`*.markdown`、`*.rst`、`*.map`；组件的 LICENSE、COPYING、NOTICE 等版权声明保留
- AI、IDE、版本控制和临时目录：`.agents/`、`.cursor/`、`.claude/`、`.codex/`、`.gemini/`、`.github/`、`.git/`、`.idea/`、`.vscode/`、`.tmp/`
- 外置数据、构建、测试和开发工具目录：`data/`、`build/`、`runtime/`、`scripts/`、`tests/`、`tools/`、`node_modules/`、`coverage/`、`official/`
- 包管理和开发清单：`composer.json`、`composer.lock`、`package.json`、各类前端 lock 文件、PHPUnit/PHPStan/Psalm 配置、Docker Compose 文件等
- 旧 Windows 入口与便捷脚本：`windows.php`、`windows.bat`
- `vendor/` 中依赖包附带的测试、示例、基准和文档目录
- 本框架的项目生成模板、`bin/rcmaker` 及其 Composer 代理、初始化与迁移工具
- 构建、下载、加密等源码 CLI 工具；运行所需的 Banner、Windows 进程管理、Linux `service` 命令、文件工具和 PHP 版本检查始终保留，不能整目录删除 `Cli/`
- 客户配置与凭据：`.env`、`.env.*`、`auth.json`、`.npmrc`、`.netrc`、`.git-credentials` 等
- 旧默认数据库：项目根的 `RCMAKER.db` 及 `-wal`、`-shm`、`-journal` 辅助文件，不删除原文件

默认规则不会笼统排除 JSON、YAML、证书、模板、数据库资源或 `public/`，避免误删业务运行时文件。上述默认排除不能替代敏感文件检查；其他名称的客户数据库或密钥仍应放到外部 `data/` 或显式排除。部署时把客户 `.env` 和需要的持久数据放在程序旁，不要分发整个 `build/`。纯目录加密与二进制构建的收集规则不同，不能认为加密会自动隐藏非 PHP 凭据。

二进制默认直接读取包内 `public/` 和 `view/`，静态应用可以从 PHAR 预加载及返回资源，不需要附带外部静态目录。包内文件只读；上传目录、运行时生成文件或需要单独更新的前端资源，应通过 `.env` 的 `app.public_path` 指向外部绝对路径。日志、PID、缓存和模板编译结果始终写入外部 `runtime/`。

## 加密 PHP

选择 `2` 后可以加密单个 PHP 文件或整个目录，并可继续下载运行时或生成单文件程序。

只加密源码时，无需选择 PHP 版本、目标系统或目标架构。交互工具直接使用当前主机对应的 `rcmakerbeast`；同时下载独立 PHP 或生成单文件程序时，询问目标系统和架构，统一使用 PHP 8.6 的 RCMAKER 扩展运行时。已有匹配的本地 Micro 时，可以通过“构建二进制程序”的本地 Micro 与源码加密选项使用。

主要配置包括：

| 配置 | 说明 |
| --- | --- |
| 输入路径 | 必填，相对于项目根目录，也支持绝对路径 |
| 输出路径 | 必填，菜单会根据输入自动给出建议路径 |
| 目标平台与架构 | 仅下载运行时或生成单文件程序时显示；默认自动识别 |
| 排除路径 | 仅目录模式显示，可排除文件或目录 |
| 覆盖目标 | 默认关闭，防止误覆盖已有文件 |
| 下载独立 PHP | 可将匹配的 `php` 或 `php.exe` 放在输出旁 |
| 生成单文件程序 | 可继续设置输出文件、Phar 入口和自定义 INI |

框架内的 `RC\Cli\EncryptPhp` 会拒绝危险路径组合。例如，输出目录不能是输入目录的祖先，避免覆盖操作误删源代码。原地加密必须明确启用覆盖。

> **重要：**
> 源码加密会执行当前构建机平台和架构对应的 `rcmakerbeast`，加密结果可以交付到其他受支持平台。请先保留源码备份，并在目标平台验证加密结果后再交付。

## Linux systemd 服务

源码项目可以选择 `3` 注册或移除 systemd 服务，也可以使用独立的 `service` 命令。打包后的 Linux CLI 程序直接运行 `service`，无需源码项目、外部 PHP 或构建工具。

```shell
sudo php index.php interact
```

交互注册时可以选择：

- 使用 PHP 执行项目 `index.php`
- 使用已经构建的 `build/rcmaker.bin`
- 服务名称
- 服务运行用户
- PHP 可执行文件绝对路径
- 注册后是否立即启动

交付二进制后，在最终部署位置执行：

```shell
# 预览服务内容，不写文件，也不启动服务
./myapp.bin service install --name=myapp --user=app --dry-run

# 注册、启用开机启动，并立即启动
sudo ./myapp.bin service install --name=myapp --user=app --now

./myapp.bin service status --name=myapp
sudo systemctl reload myapp
sudo systemctl restart myapp
journalctl -u myapp -f

# 停止、取消开机启动并移除服务文件
sudo ./myapp.bin service uninstall --name=myapp
```

`app` 必须是已经存在的 Linux 用户，并且能读程序、写应用的运行目录和外部数据目录。服务名以小写字母开头，最长 20 个字符，可包含小写字母、数字、下划线和连字符。源码项目也支持 `php index.php service install ...`。

注册生成 `/etc/systemd/system/{name}.service`，执行 `daemon-reload` 并启用开机启动；省略 `--now` 时不立即启动。重复注册同一应用可以更新服务配置；若移动目录或改名后需要更新已有服务，增加 `--replace`。该选项只允许替换 RCMAKER 标记的服务，其他应用的同名服务会被拒绝。更新运行中的服务后用 `systemctl restart` 使新配置生效。移除过程中停止或禁用失败会保留服务文件并返回失败。

`service` 在应用 Worker、HTTP 和桌面窗口启动前处理。完整包和仅核心组件的包均保留此功能，`keep_cli_tools=false` 也可使用。Windows、macOS 执行安装会明确提示仅支持 Linux；Desktop 产物需改为 CLI 产物后安装系统后台服务。

二进制自行注册时使用当前可执行文件的真实绝对路径，工作目录为程序所在目录，支持在构建后移动和改名。Workerman 服务的关键设置如下：

```ini
Type=simple
WorkingDirectory=/opt/myapp
ExecStart="/opt/myapp/myapp.bin" start
ExecReload="/bin/kill" -USR1 $MAINPID
Environment=RCMAKER_SYSTEMD=1
KillMode=mixed
KillSignal=SIGQUIT
TimeoutStopSec=60
Restart=on-failure
RestartSec=3
```

服务使用 `Type=simple` 前台托管，`ExecStart` 不带 `-d`，`RCMAKER_SYSTEMD=1` 会阻止框架进行后台守护化。停止直接向 systemd 跟踪的主进程发信号，不依赖另一个进程读取 PID 文件：Workerman 使用 `SIGQUIT` 优雅停止，Swoole 使用 `SIGTERM`；重载一般使用 `SIGUSR1`，Swoole 协程池使用 `SIGUSR2`。主进程负责协调子进程退出，超过 60 秒后由 systemd 清理残留进程。

主进程异常退出后按 `Restart=on-failure` 重试，单个 Worker 的重建仍由运行引擎负责。服务已启动不等于 HTTP 已完成初始化，应结合实际请求和日志确认。旧 `Type=forking` 模板请重新注册后用 `systemctl cat myapp` 核对；本页命令不需要 `RemainAfterExit=yes`。

> **说明：**
> systemd 的 `WorkingDirectory` 不能用命令行引号包裹。为兼容不同版本的 systemd，交互工具会拒绝包含空格、引号或反斜杠的项目路径；遇到这种情况，请先把项目移动到常规 Linux 绝对路径后再注册服务。

## Token 签名密钥

选择 `4` 可以生成以下算法的私钥和公钥：

- `RS256`、`RS384`、`RS512`、`PS256`
- `ES256`、`ES384`、`ES256K`
- `EDDSA` / Ed25519

RSA 和 EC 使用 OpenSSL，EdDSA 使用 Sodium。生成文件写入项目 `ssl/` 目录：

`PS256` 生成的是 RSA 密钥，实际签名和校验还需 `composer require phpseclib/phpseclib:^3.0`。Windows 缺少系统 openssl.cnf 时框架可使用内置配置，通常不必额外下载；确有自定义需求再填写配置路径。这一步生成签名密钥，不生成浏览器信任的 HTTPS 证书。HMAC 随机密钥和完整鉴权配置见 [令牌与鉴权](md/module/token.md)。

```text
ssl/RS256_123456.key
ssl/RS256_123456.pub
```

私钥在 Unix 上设置为 `0600`，公钥设置为 `0644`。文件名使用随机后缀，已有文件不会被覆盖。

## rcmaker AI DevKit

选择 `5` 可以安装或更新 [rcmaker AI DevKit](https://github.com/runchance/rcmaker-ai-devkit)。交互首页会读取 `.agents/rcmaker-ai-devkit.json` 并显示当前版本；没有安装时显示“未安装”。

正常联网时，工具会下载 GitHub 最新 Release 的 `rcmaker-ai-devkit.zip`。如果项目根目录已经存在同名离线包，则直接使用离线包，不再访问网络：

```text
项目根目录/
└── rcmaker-ai-devkit.zip
```

安装前会校验 ZIP 路径、文件范围、压缩包体积和版本清单。DevKit 管理的同名文件会被更新，原文件备份到：

```text
data/rcmaker-ai-devkit-backup/{时间}-{随机值}/
```

安装成功后，手工放入的离线 ZIP 会保留，确认结果无误后可以删除。DevKit 的 Release 包不含仓库 `README.md`，不会覆盖 rcmaker 项目的说明文件。

> **提示：**
> 网络不可用或 GitHub 下载失败时，访问 [Releases](https://github.com/runchance/rcmaker-ai-devkit/releases)，下载 `rcmaker-ai-devkit.zip`，放到项目根目录后重新执行 `php index.php interact`，再次选择 `5` 即可离线安装。

## 平台差异

| 能力 | Linux | macOS | Windows |
| --- | --- | --- | --- |
| 二进制构建 | 支持 x86_64 / AArch64 | 支持 Intel / Apple Silicon | 支持 x86_64 |
| PHP 加密 | 支持 | 支持 | 支持 x86_64 |
| systemd 服务 | 支持，需要 root | 不支持 | 不支持 |
| Token 密钥 | 支持 | 支持 | 支持 |
| AI DevKit 安装与更新 | 支持 | 支持 | 支持 |

## 中断与错误

- 在最终确认前选择 `n`，不会执行实际操作。
- 按 `Ctrl+C` 可以立即终止控制台。
- 输入流关闭时，控制台会正常退出。
- 单项执行失败后会显示错误并返回主菜单，不会启动 rcmaker 服务。
- 下载需要启用 `curl`，或设置 `allow_url_fopen=1`；解压制品需要启用 `zip`。
- AI DevKit 在线下载失败时会显示离线下载地址和应保存到的项目绝对路径，不会写入半成品。

传统参数脚本目前仍可用于尚未迁移的 CI 或无人值守流程，具体见 [传统二进制脚本](md/scripts/buildBin.md)、[传统加密脚本](md/scripts/encryptPhp.md)、[传统服务脚本](md/scripts/systemd.md) 和 [传统密钥脚本](md/scripts/tokenKey.md)。这些入口属于兼容备选且随时可能删除；日常操作、新项目和可交互的发布流程统一使用本页的 `interact`。
