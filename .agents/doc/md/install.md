# 安装与启动

新版 rcmaker 仅支持 PHP `8.5.x`。已经有 PHP 8.5 和 Composer，可以直接跳到“创建项目”；全新环境用下面的一条命令安装。旧项目升级前，请先核对第三方组件和扩展的兼容性。

## 安装 PHP 与 Composer

### Linux / macOS

下面的命令会自动识别系统和 CPU 架构，并将 PHP 8.5 与 Composer 安装到 `/usr/local/bin`：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh
```

需要指定安装目录时：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh -s -- 8.5 "$HOME/.local/bin"
```

脚本支持 Linux、macOS 的 `x86_64` 和 `aarch64`。安装完成后，`php` 和 `composer` 可以直接在终端中运行。指定自定义目录时，请确保该目录已经加入 `PATH`。

### Windows

在任意目录打开 PowerShell，运行：

```powershell
irm https://rcmaker.runchance.com/download/install-php.ps1 | iex
```

脚本会将 PHP 8.5 和 Composer 安装到 `%LOCALAPPDATA%\rcmaker\bin`，并加入当前用户的 `PATH`。安装位置与项目目录相互独立，因此创建项目后不需要移动 `php.exe`；创建项目后直接运行 `php index.php start`。Windows 当前提供 x86_64 版本。

安装后确认两个命令都可用：

```powershell
php -v
composer --version
```

如果旧终端没有识别到新命令，关闭后重新打开 PowerShell 即可。

也可以显式指定 PHP 8.5：

```powershell
& ([scriptblock]::Create((irm https://rcmaker.runchance.com/download/install-php.ps1))) -Version 8.5
```

> [!TIP]
> 一键脚本从 `https://rcmaker.runchance.com/download/composer` 获取 Composer。构建独立程序所需的 Micro SFX 和源码保护组件仍由 `php index.php interact` 自动处理，不需要手工下载。

## 创建项目

先确认环境：

```shell
php -v
composer --version
```

Linux 和 macOS：

```shell
composer create-project runchance/rcmaker
cd rcmaker
cp .env.example .env
php index.php start
```

Windows：

```bat
composer create-project runchance/rcmaker
cd rcmaker
copy .env.example .env
php index.php start
```

浏览器访问 `http://127.0.0.1:8680/`。看到 `Hello rcmaker!` 后，可以继续完成 [5 分钟开始](md/quick-start.md) 中的第一个 JSON 接口。

`.env.example` 保持最小默认配置：内置 Medoo + SQLite、文件缓存和文件 Session，无需 MySQL、PostgreSQL、Redis 或可选 ORM。框架基础依赖由 `composer create-project` 安装，其他组件按需添加；构建后的独立程序无需另装 PHP 或 Composer。

PHP 需启用 `pdo_sqlite`，官网运行时已包含。SQLite 使用程序外部的 `data/database/rcmaker.sqlite`，目录自动创建；已有 `RCMAKER.db` 或显式数据库路径继续保留。默认只监听本机、启动一个 APP 实例，正式部署时再调整监听地址、进程数和存储驱动。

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

项目源码已经存在时，只在缺少 `.env` 时复制示例，不覆盖已有数据库和业务配置：

```shell
test -f .env || cp .env.example .env
php index.php start
```

Windows 使用：

```bat
if not exist .env copy .env.example .env
php index.php start
```

`windows.bat` 仍可作为双击启动的便捷包装，但它内部同样执行 `php index.php start`。`windows.php` 已废弃，只用于旧命令兼容，不再承载框架启动逻辑。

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

ARCHIVE="php8.5-linux-${TARGET_ARCH}.zip"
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

ARCHIVE="php8.5-macos-${TARGET_ARCH}.zip"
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
$archive = 'php8.5-windows-x86_64.zip'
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

手动安装方式下，使用 `.\php\php.exe .\composer create-project runchance/rcmaker` 创建项目。如果希望直接使用全局 `php` 和 `composer` 命令，请使用前面的一键安装方式。

</details>

## 使用系统 PHP

使用自行安装的 PHP 时，需要保证 CLI 环境具备项目依赖的扩展，并且没有禁用 Workerman 启动需要的系统函数。Windows 没有 `pcntl` 和 `posix` 属于正常情况，框架会使用 Windows 启动方式。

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

能启动框架不代表已经具备所有组件需要的扩展。图形验证码需要 GD、FreeType 和选定图片格式；默认滑块背景为 JPEG、拼图为 PNG。独立 PHP 与 Micro 在不同平台上的编译能力可能不同，不能只检查 `php -m` 里有没有 `gd`：

```shell
php -r "echo extension_loaded('gd') ? json_encode(gd_info(), JSON_PRETTY_PRINT) : 'GD not loaded';"
```

使用这些功能前确认 `FreeType Support`、`JPEG Support`、`PNG Support`。只有 PNG 的 GD 可以完成部分 PNG 操作，但不能生成文字验证码或读取默认 JPEG 滑块背景；可为滑块配置自有 PNG 背景，不能因此假定文字验证码也可用。完整配置见[本地验证码](md/module/captcha.md)。

数据库、Redis 等扩展也按实际业务检查；SQLite/File 开发环境可用，不代表 MySQL/PostgreSQL/Redis 正式环境的客户端会自动安装。更换 CLI 的扩展不会改变已有 `.bin` / `.exe`，交付前应使用目标 Micro 重新构建并实际执行验证。

## 更新 PHP 8.5

新版仅支持 PHP `8.5.x`，不再支持降级到 8.1～8.4。更新前先停止正在运行的 rcmaker 服务，再执行安装脚本；脚本会获取下载站当前提供的 PHP 8.5 补丁版本，覆盖安装目录中的 PHP，并保留相同的命令位置。

Linux / macOS：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh -s -- 8.5
```

Windows PowerShell：

```powershell
& ([scriptblock]::Create((irm https://rcmaker.runchance.com/download/install-php.ps1))) -Version 8.5
```

更新完成后确认版本，再重新启动项目：

```shell
php -v
composer --version
```

> [!IMPORTANT]
> 更新的是当前机器的 PHP CLI，不会改变已经生成的 `.bin` 或 `.exe`。更新独立程序内置的 PHP 时，需要获取更新后的 PHP 8.5 Micro SFX 并重新构建；构建器会复用已有资源，升级前先确认构建日志中的资源来源和目标版本，不要把重新构建等同于自动升级运行时。

全部平台、架构和 ZIP 命名见 [独立 PHP CLI 下载](md/download.md)。旧式 `php85`、`php85_aarch64` 或 `php85.zip` 地址已经停用。
