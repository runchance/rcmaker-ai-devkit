# 前端与 rcmaker 的集成

## 选择交付方式

| 情况 | 建议 |
| --- | --- |
| 少量服务端页面 | 使用 `view/` 和项目已配置的模板引擎 |
| 已有 Vue、React 或其他工程 | 保留现有构建方式，将产物放入项目 `public/` 或外置静态目录 |
| 简单原生页面 | 不必先引入大型组件库或打包链 |
| 已有 Pear Admin/Layui | 仅在现有系统或明确选用的项目中加载专项 Skill |

rcmaker 不要求前端 Node.js 常驻运行。需要 Node 的项目在构建阶段生成静态资源，再交给 rcmaker 或既有静态服务器分发。详见 `.agents/doc/md/guides/frontend-delivery.md`。

## 静态目录和路由

- `document_root` 相对 `public_path()` 解析。`static_only=true` 的静态应用未命中直接 404，不会自动转入 MVC。
- SPA 的 History 深链接需要前置服务器明确回退到入口页；否则选用 Hash 路由。不能假定静态服务自动做 HTML 回退。
- 小型静态前端可留在主 APP。独立端口、进程数、重启、资源配额有需要时配置 `config/process.php` 的 `type=app` 和应用 `bind_process`。
- 不同归属的 APP 组不要监听相同 IP:port，指望 `reusePort` 根据 Host 分流。
- `enable_static_preload` 只用于符合体积与变化频率预算的资源。静态内容更新后检查缓存刷新和进程重启边界。

## API 与身份

HTTP 输入、参数校验、JWT、Session、权限、数据查询和外部请求交给 rcmaker 的 Request、Validator、Token、AutoForm/SDB、Curl 等组件。页面是否隐藏某个操作，不影响后端对该操作的授权检查。

提前定义接口的错误状态、分页、排序白名单、幂等行为和 Token 过期策略。使用实际 `config/token.php` guard 配置，避免把演示密钥、CORS 通配或未验证的资源 ID 直接用于产品。

## 单文件交付

`public/` 内构建产物会默认进入 PHAR，通常只读。上传文件、数据库、临时运行数据和需要在线独立更新的资源放在可执行程序外，例如 `phar_path() . '/data'` 或显式配置的外部 `public_path()`。

前端编译、PHP 源码保护和静态资源加密是三件不同的事。静态资源保护不能阻止浏览器查看收到的 JS、CSS 或图片。交付前必须在脱离源码目录的产物上验证页面、资源 URL、API 和刷新行为。
## Desktop 交付

目标是桌面窗口时，先按 [桌面打包手册](../../../doc/md/desktop.md) 准备项目内的静态首页，再选 Desktop 模式。预览页面时使用成品配置对应的本机 HTTP 地址，包括同组路径前缀。检查封装后的资源、接口调用、登录和页面刷新。窗口运行不改变现有模型、中间件和 API 的归属。
