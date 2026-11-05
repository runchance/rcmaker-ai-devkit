# 升级前先看

统一包 `runchance/rcmaker-php` 沿用现有业务入口，调整了安装与项目模板维护方式。从旧 `runchance/rcmaker-framework` 切换时，请先阅读[老项目迁移步骤](md/migration.md)，其中包含依赖变更、验收和回退。

内置第三方库和适配层也有兼容与安全调整，不是把依赖覆盖上去就结束；正式替换前请在项目副本中验证。

## 建议顺序

1. 保留可回退的代码和 `composer.lock`，备份真实 `.env`、配置、数据库及 `data/`。
2. 安装 PHP **8.5.12 或更高版本**，确认业务扩展可用。安装方式见[安装与启动](md/install.md)，不要用 `.env.example` 覆盖已有环境。
3. 按项目约束更新框架；只有使用了 ThinkORM、Illuminate 等可选引擎，才需要安装相应 Composer 包。
4. 在隔离环境验证登录、权限、自动表单、查询、上传下载、队列和独立 APP，再按原部署方式发布。
5. 使用二进制时重新构建，在目标平台测试实际程序；保留回退版本，不只检查源码能否启动。

## 对照项目检查

| 项目中的用法 | 需要注意 |
| --- | --- |
| 数据库与模型 | Medoo 继续内置，ThinkORM/Illuminate 按需通过 Composer 安装。`DB('think')` 保留类名和旧 `::table()`，`DB('laravel')` 保留 Capsule；确需原生连接时传 `native: true`。业务不自行初始化数据库，SDB/自动表单沿用框架入口。见[支持库](md/db/frame.md)和[SDB](md/db/sdb.md) |
| 自动表单更新、删除 | 必须有明确的操作范围，非法或丢失条件不能继续写入。见[自动表单](md/module/autoform.md) |
| JSONP | 传 PHP 数据，不再把预编码 JSON 或脚本片段当数据；数组和真实字符串按各自类型编码。见[响应](md/response.md) |
| 请求、响应与扩展子类 | 内部解析复用不需要业务改写；自定义请求的公开方法、响应的 `send()` 覆写点仍保留。旧三参数 `bad()` 与第四个位置头部数组兼容，显式命名头部用 `badWithHeaders()`。不要依赖内部缓存字段。见[请求](md/request.md)、[响应](md/response.md) |
| 登录、会话和代理 | 使用自己的 Token 密钥，按部署配置可信代理；不依赖演示密钥、不可信转发头或未知 SID。见[Token](md/module/token.md)、[Session](md/session.md)、[请求](md/request.md) |
| Excel、二维码 | Excel拒绝危险XML；二维码保留普通输出、实例/工厂、QRimage图片输出和QRtools低位转换/TCPDF数组。位流/纠错内部对象和raw私有标志仍需迁移。见[Excel](md/module/excel.md)、[二维码](md/module/qrcode.md) |
| PDF 报表 | 旧静态字体、HTML 目录模板和常用图块/边框由 RC 适配层接入；字体加密需一起发布自动生成的配套数据。复杂报表仍应实测，不把引擎升级当作逐像素等价。见[PDF](md/module/pdf.md) |
| 服务端模板 | Smarty 等上游大版本的旧语法、插件需要单独检查；静态应用不需要为了升级而改用模板。见[视图](md/view.md) |
| APP、静态应用与预热 | 仍按绑定的进程组运行，静态资源位置遵守 `public_path()`；不要把数据库连接当静态文件在主进程预热。见[APP 进程组](md/app-process.md)、[静态目录与预热](md/static-directory.md) |
| 可执行文件与数据 | 可写数据库、业务文件放在外部 `phar_path() . '/data'`；`data/` 默认不打包，需要随部署准备或首次启动创建。见[交互式工具](md/interact.md) |

各组件页还有输入限制、错误返回和事务处理的说明；上表不是全部差异清单。尤其旧业务如果调用过上游内部类、依赖未声明的宽松行为，必须单独验证，不能仅凭方法名仍在就认为完全兼容。

## Windows 开发与 Linux 发布

Windows 可以使用 SQLite、File 缓存开发，业务不要写死驱动、绝对路径或 SQL 方言。Linux 正式环境按配置切换 MySQL/PostgreSQL、Redis，验证真实进程组与资源。当前 Windows PHP 缺少部分 GD 能力时，图片验证码不能用跳过测试代替运行支持，见[运行时能力检查](md/install.md)。

源码、PHAR、普通 Micro 和加密 Micro 是不同验证对象；某个扩展在系统 PHP 中可用，不代表已经编入可执行文件。框架业务测试使用 PHP，不需要另装 Python。

## 第三方维护原则

原版尽量保持不动，RCMAKER 的兼容差异、功能和 BUG 修复优先放在适配层；必要的最小补丁单独记录。新依赖仅采用稳定发布，保留许可证。已有配置与业务数据不会通过示例配置自动覆盖。
