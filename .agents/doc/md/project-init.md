# 项目初始化

RCMAKER PHP 把框架、项目模板和交付工具放在同一个 Composer 包中维护。你不需要另下载一套“框架壳”：首次安装后，框架把入口、配置和默认应用生成到项目目录，以后由项目自己维护。

> 已有 `runchance/rcmaker` / `runchance/rcmaker-framework` 项目请先看[老项目迁移](md/migration.md)，不要在原项目上直接初始化。

## 新建项目

确认 PHP **8.5.12 或更高版本**及 Composer 2.2+ 可用：

```shell
mkdir my-app
cd my-app
composer require runchance/rcmaker-php
```

Composer 会询问是否允许本包插件运行。确认允许后，RCMAKER 展示将生成的文件，再询问是否初始化。确认后即可启动：

```shell
php index.php start
```

默认地址为 `http://127.0.0.1:8680/`。默认配置使用内置 Medoo + SQLite、文件缓存和文件 Session，不要求外部数据库、Redis 或额外 ORM；PHP 需启用 `pdo_sqlite`。

Windows 新建项目还会生成 `windows.bat`，双击即可调用统一入口；Linux / macOS 不生成。已有同名文件不覆盖。

初始化器会写入调试开关、回环监听地址和单个进程的最小配置。实际键名由模板生成，不需要手工抄写。调试开关如下：

```ini
[app]
debug = false
```

未填写的选项使用 PHP 配置中的默认值。`.env.example` 保留完整环境选项与注释，新增配置时按需复制对应项，不必整份复制。默认仍使用 SQLite、文件缓存和文件 Session，不连接外部服务。Banner、路由、中间件与应用进程结构仍在对应 PHP 配置中维护，示例末尾列出了位置。

## 手动初始化

如果跳过初始化、禁用了 Composer 插件，或者环境禁止插件，仍可运行独立命令：

```shell
php vendor/bin/rcmaker init --dry-run
php vendor/bin/rcmaker init
composer dump-autoload
php index.php start
```

第一条只预览，不写文件。第二条在终端确认后执行；自动化任务先检查预览，再使用 `init --yes`。命令不会启动服务、安装数据库或执行项目 Bootstrap。

`composer dump-autoload` 用于让新增的 `app\`、`support\` 映射生效。首次安装插件自动初始化时，会同步 Composer 本次生成的映射，无需再执行一次。

## 文件归谁维护

| 内容 | 初始化与更新行为 |
| --- | --- |
| `vendor/runchance/rcmaker-php/` | Composer 更新的框架核心、模板和工具 |
| `index.php`、`apps/`、`config/` | 首次从模板生成；已有文件不覆盖 |
| `windows.bat` | 仅 Windows 初始化时补充；已有启动器不覆盖 |
| `.env.example` | 完整环境参考；已有示例不覆盖，升级时对照包内模板合并 |
| `.env` | 不存在时从包内最小模板生成；已有文件不读取、不覆盖 |
| `composer.json` | 结构化补充缺少的框架依赖、应用命名空间，不丢弃其他字段 |
| 数据库及 `data/` | 不复制、不迁移、不清空；SQLite 在实际初始化数据库组件时按配置创建 |
| `runtime/` | 服务运行时按需建立，保存可重建的缓存、日志、Session |

重复执行 `init` 会保留已有文件、补齐缺少的模板。因此，**不要把它当成配置升级器**：已有项目故意删除过某个配置时，先预览再决定是否补回。PSR-4 命名空间冲突、路径链接或非法目标会明确报错，不擅自覆盖。

框架升级不会自动重写项目文件；模板的新选项请对照手册手动合并。插件只在本包首次安装、目标目录没有已有应用结构时提供自动初始化，普通 `composer update`、`dump-autoload` 不会重新生成项目。

升级到 v1.1.0 后，可以按 [桌面打包](md/desktop.md) 在已有项目添加 `config/desktop.php`，搭配原来的静态应用。继续开发业务时，参阅 [项目目录](md/directory.md) 和 [模型](md/db/model.md)。

## 无人值守安装

Composer 的插件许可与 RCMAKER 的生成许可是两回事，不会由框架偷偷相互开启。明确需要自动生成时，在项目 `composer.json` 中配置：

```json
{
  "config": {
    "allow-plugins": {"runchance/rcmaker-php": true}
  },
  "extra": {
    "rcmaker": {"initialize": true}
  }
}
```

保留项目本来的其他字段。`initialize: false` 可禁用自动初始化；未设置时只在交互终端询问，非交互环境不生成。`--no-plugins` 或 Composer 自身禁用插件时，改用手动命令。

## 自定义目录与源码测试

在其他位置运行命令时，明确指定项目目录：

```shell
php /path/to/rcmaker-php/bin/rcmaker init --project=/path/to/my-app --dry-run
```

该入口不依赖项目已有 `index.php` 或 `vendor/autoload.php`，适合初始化前与迁移前使用。支持项目内相对 `config.vendor-dir`，不支持把新入口初始化到项目之外的绝对 vendor 目录；这类项目应手工维护入口。使用自定义 Composer 文件名时不自动初始化。

源码仓库尚未发布到 Packagist 时，需在独立测试项目中配置本地 Composer path 仓库；不要把测试仓库设置复制到生产项目，也不要为了安装绕过 PHP 的版本要求。

[English](md/project-init.en.md) · [老项目迁移](md/migration.md) · [交互式工具](md/interact.md)
