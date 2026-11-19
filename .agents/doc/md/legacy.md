# 历史与迁移

rcmaker 现在只维护统一包 `runchance/rcmaker-php`。旧版 `runchance/rcmaker-framework` 和单独的项目壳不再开发，新项目请从 [项目初始化](md/project-init.md) 开始。

已有旧项目不应直接覆盖 `vendor/`、`.env` 或应用配置。请先在项目副本中阅读 [依赖迁移与回退](md/migration.md)，完成 PHP 版本、数据库扩展及真实请求验证后再部署。

早期项目留下的参数脚本仅作历史参考：[二进制构建](md/scripts/buildBin.md)、[PHP 加密](md/scripts/encryptPhp.md)、[systemd](md/scripts/systemd.md) 和 [Token 密钥](md/scripts/tokenKey.md)。它们不是新版本的维护入口；当前交付工作使用 [`php index.php interact`](md/interact.md)。

历史文档可帮助旧项目迁移，但不作为新项目的模板，也不意味着旧框架继续获得功能更新或修复。
