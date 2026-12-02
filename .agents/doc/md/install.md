# 安装与启动

新版 rcmaker 要求 **PHP 8.5.12 或更高版本**，不限定在 8.5.x。已有符合要求的 PHP 和 Composer，可直接跳到“创建项目”；全新环境先安装运行环境。旧项目切换新包请按[迁移步骤](md/migration.md)操作，不要覆盖已有配置。

## 安装 PHP 与 Composer

### Linux / macOS

下面的命令会自动识别系统和 CPU 架构，将 PHP 8.6 与 Composer 安装到 `/usr/local/bin`，并在安装时提供运行时选择：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh
```

菜单 `1` 为官方 origin（默认，普通 PHP，不含 RCMAKER 扩展），`2` 为 RCMAKER 扩展运行时（用于 PHP 源码加密和桌面应用）。直接回车选择 `1`，无交互终端默认 origin。PHP 固定为 8.6，不提供版本选择。

需要指定安装目录时：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh -s -- "$HOME/.local/bin"
```

无人值守可将运行时写在第二个位置参数中（`origin` 或 `rcmaker`），第一个位置参数仍为安装目录。例如：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh -s -- "$HOME/.local/bin" rcmaker
```

脚本支持 Linux、macOS 的 `x86_64` 和 `aarch64`。安装完成后，`php` 和 `composer` 可以直接在终端中运行。指定自定义目录时，请确保该目录已经加入 `PATH`。

### Windows

在任意目录打开 PowerShell，运行：

```powershell
irm https://rcmaker.runchance.com/download/install-php.ps1 | iex
```

脚本会将 PHP 8.6 和 Composer 安装到 `%LOCALAPPDATA%\rcmaker\bin`，并加入当前用户的 `PATH`。安装时可选 `1`（官方 origin，默认）或 `2`（RCMAKER 扩展），回车或无交互终端默认 origin。安装位置与项目目录相互独立，因此创建项目后不需要移动 `php.exe`；创建项目后直接运行 `php index.php start`。Windows 当前提供 x86_64 版本。

安装后确认两个命令都可用：

```powershell
php -v
composer --version
```

如果旧终端没有识别到新命令，关闭后重新打开 PowerShell 即可。

自定义安装目录可传入 `-InstallDir`。无人值守安装时，用 `-Runtime origin` 或 `-Runtime rcmaker` 指定运行时。下面的命令将 RCMAKER 扩展运行时安装到指定目录。

```powershell
& ([scriptblock]::Create((irm https://rcmaker.runchance.com/download/install-php.ps1))) -InstallDir "$HOME\rcmaker\bin" -Runtime rcmaker
```

> **提示：**
> 一键脚本从 `https://rcmaker.runchance.com/download/composer` 获取 Composer。CLI 打包不启用 PHP 源码加密和 Desktop 时使用 origin Micro；PHP 源码加密和 Desktop 由 `php index.php interact` 选取 RCMAKER 扩展 Micro。静态资源加密不影响选择。

## 创建项目

先确认环境：

```shell
php -v
composer --version
```

Linux 和 macOS：

```shell
mkdir rcmaker
cd rcmaker
composer require runchance/rcmaker-php
php index.php start
```

Windows：

```bat
mkdir rcmaker
cd rcmaker
composer require runchance/rcmaker-php
php index.php start
```

首次安装时，允许 Composer 加载本包插件，再确认生成项目文件。浏览器访问 `http://127.0.0.1:8680/`。看到 `Hello rcmaker!` 后，可以继续完成 [5 分钟开始](md/quick-start.md) 中的第一个 JSON 接口。

如果禁用了插件或跳过初始化，执行 `php vendor/bin/rcmaker init`，再运行 `composer dump-autoload` 和 `php index.php start`。生成规则及自动化安装见[项目初始化](md/project-init.md)。

生成的 `.env` 保持最小配置，只列出调试开关、监听地址和进程数。`.env.example` 是完整环境配置参考，按应用、进程、数据库、缓存、Session、队列、JWT、验证码、邮件等分组；需要时只复制相应配置项。默认使用内置 Medoo + SQLite、文件缓存和文件 Session，不连接外部服务。框架基础依赖由 Composer 安装，其他组件按需添加。

可选路径默认注释，避免空路径覆盖 `public_path()`、`runtime_path()` 的源码 / PHAR 缺省值。Banner、路由、中间件、应用与进程绑定等代码级配置在示例末尾注明维护文件，不冒充 `.env` 开关。完整清单可查看项目中的 `.env.example`。

PHP 需启用 `pdo_sqlite`，官网运行时已包含。新项目 SQLite 使用程序外部的 `data/database/rcmaker.sqlite`，目录自动创建；老项目迁移保留原配置和数据库，不自动移动。默认只监听本机、启动一个 APP 实例，正式部署时再调整监听地址、进程数和存储驱动。

## 只安装 Composer

已经有可用的 PHP，只缺少 Composer 时，可以直接下载安装。

Linux 和 macOS：

```shell
sudo mkdir -p /usr/local/bin && sudo curl -fsSL https://rcmaker.runchance.com/download/composer -o /usr/local/bin/composer && sudo chmod 0755 /usr/local/bin/composer
composer --version
```

Windows PowerShell 可以先在当前目录使用 Composer，不需要设置执行权限：

```powershell
irm https://rcmaker.runchance.com/download/composer -OutFile composer
php .\composer --version
```

此时将文档中的 `composer` 换成 `php .\composer` 即可。需要全局使用 `composer` 命令时，直接运行前面的 Windows 一键安装命令。

## 启动已有项目

项目源码已经存在时，保留原有 `.env`、数据库和业务配置，直接启动：

```shell
php index.php start
```

Windows 也使用同一条命令。缺少 `.env` 时，未配置项仍使用框架 PHP 配置的默认值；如需补齐最小 `.env` 与其他缺少的模板，先用 `php vendor/bin/rcmaker init --dry-run` 预览，再确认初始化。不要直接把完整 `.env.example` 覆盖到项目配置。

Windows 新建项目时会生成 `windows.bat`，可双击启动；它只是 `php index.php start` 的便捷包装，不依赖 `windows.php`。优先使用项目旁的 `php.exe`，没有时使用系统 `PATH` 中的 `php`，不依赖 PowerShell 别名。

已有项目缺少此文件时，可先运行 `php vendor/bin/rcmaker init --dry-run` 查看待补文件，再确认初始化；已有 `windows.bat` 不会覆盖。Linux / macOS 初始化不生成该文件。独立 `.exe` 自身支持双击启动，不需要再附带 BAT。

## 手动安装 PHP 与 Composer

一键脚本无法使用，或者需要审查每一步时，再展开对应平台。

<details>
<summary>Linux 手动安装命令</summary>

```shell
ARCH="$(uname -m)"
case "$ARCH" in
  x86_64|amd64) TARGET_ARCH="x86_64" ;;
  aarch64|arm64) TARGET_ARCH="aarch64" ;;
  *) echo "Unsupported architecture: $ARCH" >&2; exit 1 ;;
esac

ARCHIVE="php8.6-linux-origin-${TARGET_ARCH}.zip"
curl -fLO "https://rcmaker.runchance.com/download/${ARCHIVE}"
sudo mkdir -p /usr/local/bin
unzip -p "${ARCHIVE}" php | sudo tee /usr/local/bin/php >/dev/null
sudo chmod 0755 /usr/local/bin/php
sudo curl -fsSL https://rcmaker.runchance.com/download/composer -o /usr/local/bin/composer
sudo chmod 0755 /usr/local/bin/composer
rm "${ARCHIVE}"
php -v
composer --version
```

</details>

<details>
<summary>macOS 手动安装命令</summary>

```shell
ARCH="$(uname -m)"
case "$ARCH" in
  x86_64|amd64) TARGET_ARCH="x86_64" ;;
  arm64|aarch64) TARGET_ARCH="aarch64" ;;
  *) echo "Unsupported architecture: $ARCH" >&2; exit 1 ;;
esac

ARCHIVE="php8.6-macos-origin-${TARGET_ARCH}.zip"
curl -fLO "https://rcmaker.runchance.com/download/${ARCHIVE}"
unzip -p "${ARCHIVE}" php > ./php
chmod 0755 ./php
sudo mkdir -p /usr/local/bin
sudo mv ./php /usr/local/bin/php
sudo curl -fsSL https://rcmaker.runchance.com/download/composer -o /usr/local/bin/composer
sudo chmod 0755 /usr/local/bin/composer
rm "${ARCHIVE}"
php -v
composer --version
```

如果 macOS 阻止首次运行，请确认文件来自 rcmaker 官方地址，再执行：

```shell
sudo xattr -d com.apple.quarantine /usr/local/bin/php
```

</details>

<details>
<summary>Windows 手动安装命令</summary>

```powershell
$archive = 'php8.6-windows-origin-x86_64.zip'
Invoke-WebRequest "https://rcmaker.runchance.com/download/$archive" -OutFile $archive
New-Item -ItemType Directory -Force -Path php | Out-Null
Expand-Archive -Path $archive -DestinationPath php -Force
Remove-Item $archive
.\php\php.exe -v
```

解压后应存在 `php\php.exe`。继续下载 Composer 时，不需要设置执行权限：

```powershell
irm https://rcmaker.runchance.com/download/composer -OutFile composer
.\php\php.exe .\composer --version
```

手动安装方式下，先创建并进入项目目录，再用所下载 PHP 与 Composer 的实际绝对路径执行 `composer require runchance/rcmaker-php`，随后用同一 PHP 执行 `index.php start`。不要假设下载目录和新项目是同一个目录。需要全局 `php`、`composer` 命令时，使用前面的一键安装方式。

</details>

## 使用系统 PHP

使用自行安装的 PHP 时，需要保证 CLI 环境具备项目依赖的扩展，并且没有禁用 CLI 多进程启动需要的系统函数。Windows 没有 `pcntl` 和 `posix` 属于正常情况，框架会使用 Windows 启动方式。

Linux 启动若提示 `Function [函数名] is not available`，请核对**当前 CLI PHP** 的扩展和 `disable_functions`；不是去修改框架或第三方源码。可先运行 `php --ini`、`php -m` 确认用的是哪套配置。缺失必需函数时程序会以退出码1停止，systemd/部署脚本可以据此识别失败；不应捕获后继续当作启动成功。

<details>
<summary>查看 Linux 常用系统函数</summary>

```text
stream_socket_server
stream_socket_client
pcntl_signal_dispatch
pcntl_signal
pcntl_alarm
pcntl_fork
pcntl_wait
posix_getuid
posix_getpwuid
posix_kill
posix_setsid
posix_getpid
posix_getppid
posix_getpwnam
posix_getgrnam
posix_getgid
posix_setgid
posix_initgroups
posix_setuid
posix_isatty
proc_open
proc_get_status
proc_close
shell_exec
exec
putenv
getenv
```

</details>

## 按功能检查扩展

2026-11-05 已在 Ubuntu 24 实测官网下载的 **Linux x86_64 PHP 8.5.12 CLI 与 Micro**：均内置 `pdo_pgsql` 和 Imagick 3.8.1。PostgreSQL 实际读写、SDB、自动表单，以及普通/源码加密二进制均通过；Imagick 的 PNG、JPEG、WebP 编解码和缩放裁剪通过。这是对应构建的验证结果，不代表其他平台或旧缓存也相同。

可先检查当前 CLI：

```shell
php -r "echo json_encode(['pdo'=>PDO::getAvailableDrivers(),'imagick'=>extension_loaded('imagick')], JSON_PRETTY_PRINT);"
```

能启动框架不代表已经具备所有组件需要的扩展。图形验证码需要 GD、FreeType 和选定图片格式；默认滑块背景为 JPEG、拼图为 PNG。独立 PHP 与 Micro 在不同平台上的编译能力可能不同，不能只检查 `php -m` 里有没有 `gd`：

```shell
php -r "echo extension_loaded('gd') ? json_encode(gd_info(), JSON_PRETTY_PRINT) : 'GD not loaded';"
```

使用这些功能前确认 `FreeType Support`、`JPEG Support`、`PNG Support`。只有 PNG 的 GD 可以完成部分 PNG 操作，但不能生成文字验证码或读取默认 JPEG 滑块背景；可为滑块配置自有 PNG 背景，不能因此假定文字验证码也可用。完整配置见[本地验证码](md/module/captcha.md)。

数据库、Redis 等扩展也按实际业务检查；SQLite/File 开发环境可用，不代表 MySQL/PostgreSQL/Redis 正式环境的客户端会自动安装。更换 CLI 的扩展不会改变已有 `.bin` / `.exe`，交付前应使用目标 Micro 重新构建并实际执行验证。

如果项目 `build/` 下留有旧的离线 Micro SFX，同名缓存可能继续被构建器复用；需更新该文件，或移出旧缓存后重新构建。Imagick 不替代验证码使用的 GD，格式列表中出现 PDF/SVG 也不等于外部委托程序、字体和安全策略都已具备。

## 更新 PHP

框架最低要求 PHP **8.5.12**，当前官网安装和交互式打包统一使用 **PHP 8.6**，旧系列运行时不再维护。打包不再出现 8.5/8.6 版本选择，仍可按目标平台指定匹配的本地 Micro SFX。若运行时下载返回 HTTP 404，请升级至最新版 RCMAKER 框架，再重新构建。具体构建选项和 Linux 二进制自注册服务见 [交互工具](md/interact.md)。

PHP 8.6 适配保留了 PHP 8.5 的调用方式：表单正文中的 NUL 字节按原生表单解析规则保留；Curl 和分页查询支持公开 DTO 属性并保持 URL 编码语义；对象池使用整数对象标识；没有捕获状态的内部静态闭包可以利用 PHP 8.6 的闭包缓存。框架自有 Session 不依赖 PHP 原生 Session 的默认配置。

更新前先停止使用该 PHP 的服务，再执行安装脚本；脚本提供 PHP 8.6 origin / RCMAKER 扩展运行时选择（默认 origin），保留相同一键命令，并检查下载的实际版本不低于 8.5.12。

Linux / macOS：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh
```

Windows PowerShell：

```powershell
irm https://rcmaker.runchance.com/download/install-php.ps1 | iex
```

更新完成后确认版本，再重新启动项目：

```shell
php -v
composer --version
```

> **重要：**
> 更新的是当前机器的 PHP CLI，不会改变已经生成的 `.bin` 或 `.exe`。更新独立程序内置的 PHP 时，需要使用 PHP 8.6 的匹配 Micro SFX 重新构建。构建器可能复用已有缓存，升级前先核对日志中实际使用的资源。

全部平台、架构和 ZIP 命名见 [PHP 8.6 运行时下载](md/download.md)。旧式 `php85`、`php85_aarch64` 或 `php85.zip` 地址已经停用。
