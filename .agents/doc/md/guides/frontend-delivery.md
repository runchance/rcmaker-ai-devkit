# 实践：接入前端并交付

rcmaker 不限定前端技术栈。原生 HTML、Vue、React、已有后台模板都可以接入；选型取决于页面复杂度、团队经验和已有代码，而不是框架的固定要求。

## 先选页面组织方式

| 项目情况 | 合理做法 | 交付方式 |
| --- | --- | --- |
| 少量服务端页面 | 使用 [原生视图或现有模板引擎](md/view.md) | 与 PHP 应用一同打包 |
| 中大型管理界面 | Vue / React 等前端项目，使用已有组件系统 | 构建为静态资源后放入 `public/` |
| 已有 Pear Admin 或其他后台 | 保留现有结构，按实际依赖维护 | 原有静态资源随项目交付 |
| 高频更新的独立前端 | 前端资源部署在外置静态目录或专门服务 | 与后端独立更新 |

**没有默认的后台模板。** 对新项目先确认页面、交互、可维护性、浏览器要求和资源预算，再选实现方式；已有项目不为“统一”而重做界面。

## 构建结果如何进入 rcmaker

对于需要 Node.js 构建的前端项目，在开发机器完成编译，生成 HTML、CSS、JS 等静态文件，再复制构建产物到项目 `public/console/`。运行中的 rcmaker 只负责按配置返回静态资源，目标服务器不必为了提供这些文件而安装 Node.js。

<div class="doc-flow-inline"><span>前端源码</span><i aria-hidden="true">→</i><span>构建产物</span><i aria-hidden="true">→</i><span>public/console</span><i aria-hidden="true">→</i><span>PHAR + Micro</span></div>

例如在 `config/app.php` 的 `app` 数组中声明一个静态应用，沿用主 APP 进程组：

```php
'app' => [
    'console' => [
        'domains' => ['console.example.com'],
        'document_root' => 'console',
        'enable_static_file' => true,
        'enable_static_gzip' => true,
        'enable_static_preload' => true,
        'static_preload_extensions' => ['html', 'css', 'js', 'svg'],
        'static_only' => true,
    ],
],
```

`document_root => 'console'` 相对 `public_path()` 解析，通常指向 `public/console`。上例仅是需并入现有配置的 `app` 部分，不要覆盖项目原有应用定义。

当控制台需要独立端口、Worker 数量、重启或内存预算时，再为它指定 `bind_process`，并在 `config/process.php` 建立 `type => 'app'` 组。不要让不同进程组绑定相同 IP:port 后依赖 `reusePort` 按域名分流。

## 路由、认证与数据

- **单页应用路由：** 纯静态 `static_only` 不能假设所有深层路径都会自动回退到 `index.html`。可选择 Hash 路由，或由明确配置的前置 Web 服务器处理 History 回退。
- **API：** 数据接口交给 rcmaker 的 Controller、Validator、SDB、AutoForm 与 Token；前端样式库不替代后端权限验证。
- **鉴权：** 按项目配置 JWT guard、Cookie/Token 传输、CORS 和过期处理；前端隐藏按钮不是权限控制。
- **预加载：** 只预热频繁访问且体积适中的资源，更新文件后根据平台重启或可靠刷新。大媒体与频繁变动文件不适合盲目全量预热。

## 交付为桌面窗口

在 `php index.php interact` 选择 Desktop，然后选择上述静态应用。成品启动项目后，原生窗口访问配置中的本机 HTTP 首页。沿用已完成的前端构建和 API，验收时按 WebView 实际打开的地址检查权限、资源路径与页面刷新。见 [打包桌面应用](md/desktop.md)。

## 发布前确认

1. 检查构建产物的资源路径与浏览器刷新行为；确认请求真正到达对应 APP 组。
2. 检查实际 API 的身份隔离、错误提示与跨域行为。
3. 用 [`interact`](md/interact.md) 生成可执行程序，在脱离源码目录的环境中验证页面与资源。
4. 上传文件、SQLite、运行日志和需要在线更新的静态文件保留在程序外，不能写入只读 PHAR。

可选的 PHP 源码加密与 [静态资源保护](md/static-encryption.md) 只保护存储和分发；浏览器收到的 HTML、CSS、JS 仍可以被查看和保存。
