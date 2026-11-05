# 老项目迁移到 RCMAKER PHP

新版统一使用 `runchance/rcmaker-php`。旧项目不需要重建业务：`RC\` 命名空间、控制器、模型、请求与响应、SDB、自动表单、应用进程组和交付入口继续沿用。

**迁移不是把新模板覆盖到旧项目。** 工具只修改项目 `composer.json` 中的框架依赖与 PHP 最低版本，并备份原清单；业务兼容性、第三方库变化和部署验收仍需要项目自己验证。

## 迁移前先确认

| 检查项 | 要求 |
| --- | --- |
| PHP | CLI、FPM 或独立运行时均需 **8.5.12 或更高版本**；不能只改 Composer 的模拟版本 |
| Composer | 2.2+；新框架与旧 `runchance/rcmaker-framework` 不能同时安装 |
| 项目备份 | 代码、`composer.json`、`composer.lock`、`.env`、配置、数据库及 `data/` |
| 旧版本跨度 | 较老版本先阅读[升级检查](md/upgrade.md)，不承诺所有上游内部 API 无差异 |
| 测试位置 | 先复制项目到独立目录；使用不同端口、独立数据库与缓存前缀，不连接生产任务或队列 |

真实数据的备份、停写和恢复由部署流程完成，迁移工具不会连接数据库。不要将备份上传到公开仓库。

## 1. 获取独立迁移工具

旧项目还没有新包，不能先运行它的 `vendor/bin/rcmaker`。把新框架源码放到**项目外的独立目录**，例如：

```shell
git clone https://github.com/runchance/rcmaker-php.git ../rcmaker-php-tools
php ../rcmaker-php-tools/bin/rcmaker help
```

也可下载新仓库的 ZIP 并解压到项目外。迁移命令只使用包内 `src/Project`，不要求工具目录先安装框架依赖，也不加载旧项目的配置或 Bootstrap。

下面的命令均在**旧项目的测试副本根目录**执行。如果目录位置不同，请调整工具路径，或加 `--project=/path/to/old-project`。

## 2. 预览依赖变更

```shell
php ../rcmaker-php-tools/bin/rcmaker migrate --dry-run
```

常见项目会预览修改一个文件：

```text
~ composer.json
```

变更为：

```json
{
  "require": {
    "php": ">=8.5.12",
    "runchance/rcmaker-php": "*@stable"
  }
}
```

这是变更部分，不是让你用这几行替换整个清单。工具删除 `require` / `require-dev` 中的旧框架依赖，保留其他依赖、脚本、自动加载、仓库等字段；不会删除项目原来的 `name`，也不会添加范围过宽的 `replace`。

如果项目的 `config.platform.php` 模拟了更旧的 PHP，或入口硬编码了 `vendor/runchance/rcmaker-framework`，工具会停止并提示先手工处理。不要通过忽略平台要求绕过它。

## 3. 确认修改并保留备份

```shell
php ../rcmaker-php-tools/bin/rcmaker migrate
```

终端确认后执行。无人值守环境可在完成预览后使用 `--yes`。需要指定新包的稳定版范围时，增加 `--constraint="^1.0"`，版本范围应以实际发布版本为准。

工具会输出类似：

```text
迁移备份：data/migration/20261105-120000-012345abcdef
```

该目录保存原 `composer.json` 及前后摘要，不包含数据库和环境配置。`composer.lock`、`vendor/`、入口、业务、静态资源、`.env` 和现有配置保持不动。检查备份目录不进入 Git，记录备份 ID。

## 4. 更新 Composer 依赖

```shell
composer update --with-all-dependencies
composer check-platform-reqs
```

允许加载 `runchance/rcmaker-php` 的 Composer 插件。检测到旧项目结构时，插件会保留已有项目，不自动初始化。禁用插件不影响后续手动工具使用。

若依赖冲突，先阅读 Composer 输出，调整项目明确使用的可选组件版本。不要删除业务依赖来“强行安装”，也不要用 `--ignore-platform-reqs` 代替环境修复。

如果新包尚未发布到 Packagist，此步骤不能直接从公共源安装；先用本地 path 仓库完成隔离测试，正式迁移待稳定版本发布后再执行。不要直接把工具源码复制进旧 `vendor/`。

## 5. 核对入口与配置

旧版常见入口仍可使用：

```php
<?php
define('ROOT_PATH', __DIR__);
require_once ROOT_PATH . '/vendor/autoload.php';
```

以后统一通过 `php index.php start`、`php index.php interact` 运行。保留原应用的数据库、Session、Token 密钥、可信代理、进程组与静态资源设置；不要为了迁移复制新 `.env.example` 覆盖原文件。

旧 `windows.php`、`windows.bat`、`scripts/` 不会被自动删除，也不会被新模板覆盖。Windows 新项目仍生成调用 `index.php start` 的 `windows.bat` 便捷包装；不再生成 `windows.php` 和传统脚本。

不要求运行 `init`。只有确实需要补充模板文件时，才执行 `php vendor/bin/rcmaker init --dry-run` 检查，确认补回配置不会改变项目原来的行为。

## 6. 验收后再发布

在独立测试端口启动副本，不要对生产目录执行控制命令：

```shell
php index.php start
```

至少验证以下内容：

- 首页、JSON、上传下载、错误响应与请求参数。
- 登录、JWT / Session、权限中间件与可信代理。
- 自动表单、SDB、事务及项目实际使用的数据库驱动。
- 独立 APP、静态应用的绑定、端口、预热和重启。
- 项目实际使用的队列、定时任务与可选组件。
- 如果交付二进制：用 `php index.php interact` 重新构建，在目标系统验证；旧二进制不会因为换了源码依赖而自动更新。

静态资源遵守 `public_path()`，可写持久数据使用 `phar_path() . '/data'`。`data/` 默认不进入二进制，不能随清理 `runtime/` 删除。对比性能要使用相同进程数、PHP 设置、响应和压测参数。

## 出错如何回退

**只改了清单、还未更新依赖时**，用刚才记录的备份 ID：

```shell
php ../rcmaker-php-tools/bin/rcmaker migrate --rollback=20261105-120000-012345abcdef --dry-run
php ../rcmaker-php-tools/bin/rcmaker migrate --rollback=20261105-120000-012345abcdef
```

工具只恢复原清单；如果清单在迁移后又被修改，会拒绝自动覆盖，需要人工合并。重复回退不会破坏文件。

**已经更新依赖或发布后**，只恢复清单不够：恢复迁移前成套的代码、`composer.json` 与 `composer.lock`，然后运行 `composer install` 对齐依赖，再验证原部署。数据库与外置数据按部署备份策略恢复；工具不回滚数据库，也不清空 `vendor/` 或数据目录。

[English](md/migration.en.md) · [升级检查](md/upgrade.md) · [项目初始化](md/project-init.md)
