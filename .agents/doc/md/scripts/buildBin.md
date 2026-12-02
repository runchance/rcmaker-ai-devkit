# 二进制打包

在项目根目录启动交互工具，选择“构建二进制可执行文件”。

```shell
php index.php interact
```

打包默认使用 PHP 8.6，工具自动选择运行时。框架仍支持 PHP 8.5.12 或更高版本，旧版运行时下载已停止维护。

## 打包设置

首次进入时依次选择运行模式、操作系统、架构和组件，再设置排除路径、PHP 源码加密、静态资源加密及自定义 INI。操作系统和架构默认自动检测，也可选择其他受支持目标。

| 场景 | 使用的运行时 |
| --- | --- |
| CLI，未加密 PHP 源码 | 官方运行时（origin） |
| CLI，仅加密静态资源 | 官方运行时（origin） |
| 加密 PHP 源码 | RCMAKER 扩展运行时 |
| Desktop | RCMAKER 扩展运行时，保持原有平台选择规则 |

官方运行时不含 RCMAKER 相关扩展，其他扩展与同系列对应包一致。静态资源加密不影响运行时选择。Linux Desktop 使用专用运行时，Windows 和 macOS 使用对应的 RCMAKER 扩展运行时。

本地 Micro SFX 路径可留空，由框架自动获取所需文件。填写本地路径时，应使用与目标平台、架构及所选功能匹配的 Micro。

## 保存与沿用配置

成功打包后，工具在项目 `config/build.conf` 保存本次模式、平台、架构、组件、Micro 路径、排除项、源码及静态资源加密选项、自定义 INI。

下次选择构建时，工具先询问是否沿用上次配置。

- 选择“是”，直接按保存的配置打包。
- 选择“否”，重新进入完整向导。
- 取消或构建失败时，保留上次成功的打包配置。
- 配置无法读取时，显示原因并重新进入向导。

`config/build.php` 继续管理组件配置。`config/build.conf` 记录上次成功的完整打包选项，运行时采用框架当前默认版本。打包配置文件不会进入最终程序。

## 组件与资源

完整打包保留全部可选组件；按需打包可选择 PDF、Excel、拼音、验证码、模板、邮件和二维码等组件。详细规则见 [组件打包](md/build-components.md)。

额外排除项填写相对于项目根目录的文件或目录，多个路径用逗号分隔，例如 `.env,storage/private`。目录及其子文件会一并排除。入口 `index.php` 必须保留。

静态资源加密可按应用及文件后缀选择，在构建副本中处理。项目源码目录和原有静态资源保持原状。

自定义 INI 可填写配置文本，例如 `memory_limit=256M;post_max_size=50M`，也可填写项目中的 INI 文件路径。

## 构建环境与输出

宿主 PHP 需要启用 `phar`、`zip`，下载使用 cURL 或 PHP URL 流。交互工具会处理 `phar.readonly` 的启动设置。

| CLI 目标 | 输出文件 |
| --- | --- |
| Linux x86_64 / AArch64 | `build/rcmaker.bin` |
| macOS x86_64 / Apple Silicon | `build/rcmaker.bin` |
| Windows x86_64 | `build/rcmaker.exe` |

Desktop 的应用选择与交付方式见 [桌面端打包](md/desktop.md)。

Linux 或 macOS 可执行 `./build/rcmaker.bin`，Windows 可执行 `build\rcmaker.exe`。程序应在对应平台和架构上运行。项目代码更新后重新打包。

## 下载提示与旧项目

下载返回 HTTP 404 时，请升级到最新版 RCMAKER 框架后重试。旧版运行时已不再维护。下载清单见 [运行时下载](md/download.md)。

旧项目可能保留 `scripts/buildBin.php`。升级后的统一入口为 `php index.php interact`，使用当前构建逻辑与配置复用功能。完整操作见 [交互式项目工具](md/interact.md)。