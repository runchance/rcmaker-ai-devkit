# PHP 8.6 运行时下载

rcmaker 框架仍支持 **PHP 8.5.12 或更高版本**，官网当前维护 PHP 8.6 运行时下载。旧系列已停止维护。CLI ZIP 中只有一个 `php` 或 `php.exe`，下载后可用 `php -v` 确认实际版本。

## 选择运行时

| 类型 | 内容 | 用途 |
| --- | --- | --- |
| **官方运行时（origin）** | 不含 RCMAKER 相关扩展，其他扩展与同系列对应包一致 | 普通 PHP 环境安装、未启用 PHP 源码加密且未选择 Desktop 的 CLI 打包 |
| **RCMAKER 扩展运行时** | 含 RCMAKER 相关扩展 | PHP 源码加密以及所有 Desktop 打包 |

静态资源加密不影响运行时选择。Micro SFX 供单文件打包使用，普通环境安装请下载 PHP CLI。Linux Desktop 仍由交互工具选用专用 Micro，Windows 和 macOS Desktop 保持原有平台选择逻辑。官方运行时如使用 UPX 压缩，可由官方 UPX 解包；macOS 包未压缩。

一键安装脚本安装 **PHP 8.6** 及 Composer，运行时菜单中 `1` 为官方 origin（默认），`2` 为 RCMAKER 扩展运行时。回车或无交互终端默认 origin，Composer 从 `/download/composer` 获取。构建时运行 `php index.php interact`，框架自动选择、校验并获取 Micro SFX 和其他必需组件。

## 一键安装

Linux 和 macOS：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh
```

Windows PowerShell：

```powershell
irm https://rcmaker.runchance.com/download/install-php.ps1 | iex
```

脚本自动处理平台、架构、执行权限和命令路径，安装 PHP 8.6 并允许选择运行时。无交互终端使用 origin；显式指定 `origin` / `rcmaker` 的参数用法见 [安装与启动](md/install.md)。

## 更新运行时

2026-11-05 的扩展测试记录对应旧 PHP 8.5 构建，不能直接视为 PHP 8.6 的实测结论。安装后按业务检查扩展，见 [扩展检查](md/install.md#按功能检查扩展)。

重新运行安装命令可以更新到当前 PHP 8.6 运行时。安装脚本及交互式打包不再提供 PHP 8.5/8.6 版本选择。

Linux / macOS：

```shell
curl -fsSL https://rcmaker.runchance.com/download/install-php.sh | sh
```

Windows PowerShell：

```powershell
irm https://rcmaker.runchance.com/download/install-php.ps1 | iex
```

请先停止正在运行的服务，并在完成后使用 `php -v` 确认版本。完整注意事项见 [更新 PHP](md/install.md#更新-php)。

## 支持矩阵

| 操作系统 | 架构 | 状态 | ZIP 内文件 |
| --- | --- | --- | --- |
| Linux | `x86_64` | 支持 | `php` |
| Linux | `aarch64` | 支持 | `php` |
| macOS | `x86_64` | 支持 | `php` |
| macOS | `aarch64` | 支持 | `php` |
| Windows | `x86_64` | 支持 | `php.exe` |
| Windows | `aarch64` | 暂未提供 | - |

架构别名会统一处理：`amd64`、`x64` 对应 `x86_64`，`arm64` 对应 `aarch64`。

## 文件命名

当前统一使用 PHP 8.6，两种运行时的普通 CLI 与 Micro ZIP 命名如下：

```text
php8.6-{platform}-origin-{arch}.zip
php8.6-micro-{platform}-origin-{arch}.zip
php8.6-{platform}-{arch}.zip
php8.6-micro-{platform}-{arch}.zip
```

例如，Linux AArch64 的官方 CLI 与官方 Micro 下载地址：

```text
https://rcmaker.runchance.com/download/php8.6-linux-origin-aarch64.zip
https://rcmaker.runchance.com/download/php8.6-micro-linux-origin-aarch64.zip
```

## PHP 8.6 下载清单

| 目标平台 | 官方 CLI（origin） | 官方 Micro（origin） | RCMAKER 扩展 CLI | RCMAKER 扩展 Micro |
| --- | --- | --- | --- | --- |
| Linux x86_64 | [下载](https://rcmaker.runchance.com/download/php8.6-linux-origin-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-linux-origin-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-linux-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-linux-x86_64.zip) |
| Linux AArch64 | [下载](https://rcmaker.runchance.com/download/php8.6-linux-origin-aarch64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-linux-origin-aarch64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-linux-aarch64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-linux-aarch64.zip) |
| macOS Intel | [下载](https://rcmaker.runchance.com/download/php8.6-macos-origin-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-macos-origin-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-macos-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-macos-x86_64.zip) |
| macOS Apple Silicon | [下载](https://rcmaker.runchance.com/download/php8.6-macos-origin-aarch64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-macos-origin-aarch64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-macos-aarch64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-macos-aarch64.zip) |
| Windows x86_64 | [下载](https://rcmaker.runchance.com/download/php8.6-windows-origin-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-windows-origin-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-windows-x86_64.zip) | [下载](https://rcmaker.runchance.com/download/php8.6-micro-windows-x86_64.zip) |

Windows AArch64 尚未提供。若下载返回 HTTP 404，请先升级到最新版 RCMAKER 框架，再重新下载或构建；旧版运行时已不再维护。

## 解压与使用

Linux 和 macOS 的压缩包内文件名为 `php`，解压后需要增加执行权限：

```shell
unzip php8.6-linux-origin-x86_64.zip
chmod 0755 php
./php -v
```

Windows 的压缩包内文件名为 `php.exe`：

```powershell
Expand-Archive .\php8.6-windows-origin-x86_64.zip -DestinationPath .\php-runtime
.\php-runtime\php.exe -v
```

完整的环境安装命令和项目启动步骤见 [安装与启动](md/install.md)。一键脚本会同时安装 Composer；已经有 PHP 时，也可以按照该页说明单独下载 Composer。

## 构建与源码保护

安装开发环境使用上面的官方 CLI。CLI 打包无 PHP 源码加密且无 Desktop 时使用官方 Micro；PHP 源码加密和 Desktop 则使用 RCMAKER 扩展 Micro。Linux Desktop 仍自动选取专用 Micro，Windows 与 macOS 沿用原逻辑。目标机图形运行库见 [桌面平台要求](md/desktop.md#构建和启动)。

在项目根目录启动交互工具：

```shell
php index.php interact
```

选择“构建二进制可执行文件”或“加密脚本”后，操作系统和架构默认自动识别，构建默认 PHP 8.6。首次成功打包后 `config/build.conf` 会保存完整选项；下次可选择直接沿用，或重新进入向导。组件选择仍由 `config/build.php` 管理。框架会根据目标环境取得所需资源并校验下载、解压和文件类型。

> **说明：**
> 运行交互工具的宿主 PHP 必须启用 `zip` 扩展，并且需要启用 `curl` 或设置 `allow_url_fopen=1`。源码保护流程使用构建机平台对应的工具，加密载荷不区分平台；独立 PHP 和 Micro SFX 仍按目标平台、架构下载。

## 传统脚本（兼容备选）

`scripts/buildBin.php` 和 `scripts/encryptPhp.php` 目前仍可用于旧 CI 和旧自动化流程，但随时可能删除。新项目应使用 [交互式项目工具](md/interact.md)，不要建立新的传统脚本依赖。
