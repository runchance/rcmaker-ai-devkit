# 打包桌面应用

从 rcmaker v1.1.0 起，交互工具可以把项目打包成带原生 WebView 窗口的桌面程序。窗口打开的是同一个 PHP 项目在本机提供的 HTTP 页面。项目里的 API、数据库和静态资源沿用原来的开发方式。

## 准备一个窗口首页

已有静态应用的项目可以直接选择它。下面用一个独立的静态应用演示最小配置，保留项目原有的应用和主服务。

1. 在项目里创建 `public/desktop/index.html`。可以先放一个简单的 HTML 页面，也可以放前端构建后的文件。
2. 在 `config/app.php` 的 `app` 数组里加入 `desktop` 项。多应用项目保留已有项，将默认应用也保留在列表里。

```php
// 合并到 config/app.php 的返回数组。
'default_app' => 'index',
'app' => [
    'index' => [],
    'desktop' => [
        'bind_process' => 'DESKTOP_WEB',
        'document_root' => BASE_PATH . '/public/desktop',
        'enable_static_file' => true,
        'static_only' => true,
        'index_default' => 'index.html',
    ],
],
```

3. 在 `config/process.php` 的返回数组里加入同名进程组。示例使用回环地址和一个独立端口。

```php
'DESKTOP_WEB' => [
    'type' => 'app',
    'listen' => 'http://127.0.0.1:8681',
    'default_app' => 'desktop',
    'count' => 1,
],
```

4. 运行 `php index.php start`，在浏览器打开 `http://127.0.0.1:8681/`。能访问后停止源码实例，给桌面程序留出端口。

如果页面要在同一地址调用动态接口，请把静态文件和 API 放在同一个可处理动态路由的应用内，并关闭该应用的 `static_only`。已经拆开的前后端仍按原来的 HTTP 地址、鉴权和跨域配置访问。只在本机使用的服务可监听 `127.0.0.1`。

## 构建和启动

```shell
php index.php interact
```

选择 **构建二进制可执行文件 → Desktop**，随后选择目标操作系统、架构和窗口首页。构建默认 PHP 8.6，Desktop 始终使用 RCMAKER 扩展 Micro。构建机的 PHP 无须加载 `rcdesktop`。框架会按目标选取带扩展的 Micro，能在构建机运行该 Micro 时会提前验证，跨目标时在成品启动时验证。Linux Desktop 选用专用 Micro，源码加密仍由构建机平台对应的工具完成。静态资源加密不影响运行时选择。

| 目标系统 | 输出 | 打开方式与运行要求 |
| --- | --- | --- |
| Windows x86_64 | `build/rcmaker-desktop.exe` | 双击打开，目标机需要 WebView2 Runtime。 |
| Linux x86_64 / AArch64 | `build/rcmaker-desktop.bin` | 在图形会话运行。文件管理器允许执行时可双击，也可以执行 `./rcmaker-desktop.bin`。需要 GTK 3 和 WebKitGTK 4.1。 |
| macOS Intel / Apple Silicon | `build/rcmaker-desktop.app` 和 `build/rcmaker-desktop.bin` | Finder 双击 `.app`，终端使用 `.bin`。Windows 构建机另生成 `.app.zip`，在 Mac 上解压可保留执行权限。 |

Windows 的 WebView 依赖见 [Microsoft WebView2 文档](https://learn.microsoft.com/microsoft-edge/webview2/concepts/distribution)。macOS 对外分发时，在目标设备上验收签名、公证和首次打开流程，见 [Apple 分发指南](https://developer.apple.com/documentation/xcode/packaging-mac-software-for-distribution)。

CLI 仍是默认选项，产物为 `rcmaker.exe` 或 `rcmaker.bin`。完整与按需打包、PHP 源码加密、静态资源加密沿用同一交互工具，见 [交互式项目工具](md/interact.md)。

## 指定应用和窗口属性

交互菜单里的选择优先。默认值依次来自 `config/desktop.php` 的 `app`、`config/app.php` 中第一个标记 `desktop => true` 的可用静态应用、静态应用列表中的第一项。自动回退时，参与选择的静态根目录必须存在。构建时还会检查首页、监听地址和端口。

在 `config/desktop.php` 里设置窗口。已有项目缺少这个文件时可以新建。以下配置选择上面的 `desktop` 应用：

```php
<?php

return [
    'app' => 'desktop',
    'title' => '库存工作台',
    'width' => 1280,
    'height' => 800,
    'resizable' => true,
    'maximizable' => true,
    'minimizable' => true,
    'tray' => false,
    'close_action' => 'exit',
    'show_on_ready' => true,
    'icon' => null,
];
```

| 配置 | 行为 |
| --- | --- |
| `app` | 静态应用名。填 `null` 使用上述选择顺序。 |
| `title`、`width`、`height` | 窗口标题及初始尺寸。 |
| `resizable`、`maximizable`、`minimizable` | 窗口的调整、最大化和最小化选项。 |
| `tray`、`close_action` | 默认 `exit`。需要关闭后收进托盘时，设为 `tray => true` 和 `close_action => 'tray'`，并确认目标运行时支持托盘。 |
| `show_on_ready` | Windows 默认等待首次页面加载再显示窗口。自定义 Micro 需要支持该能力。 |
| `icon` | 可选原生窗口图标。相对路径以交付目录为准，图标应作为外置文件随应用交付。 |

Desktop 要使用项目默认的 CLI 运行引擎和本机 HTTP 地址。若静态应用绑定了域名，绑定列表应包含 `127.0.0.1` 或 `localhost`。静态根目录和首页须在项目内，并且随本次构建打包。

## 启动、退出和文件位置

程序先启动原来的 APP 与后台进程。静态应用预热后，桌面进程等首页返回 HTTP 2xx，再打开 WebView。默认关闭窗口会带着同一实例的后台进程一起退出。托盘模式下关闭窗口会隐藏，选择托盘里的退出才停止实例。

```text
交付目录/
├── rcmaker-desktop.app 或对应平台的 exe / bin
├── .env                       可选部署配置
├── runtime/logs/desktop.log    窗口和首页启动错误
└── data/                       默认持久数据和文件数据库
```

将成品放在可写目录。macOS 的 `.app` 与 `.bin` 都以所在的外层目录为准，`runtime/` 和 `data/` 与它们同级。升级时保留需要备份的 `data/` 和部署用的 `.env`。

| 现象 | 从哪里查 |
| --- | --- |
| 菜单没有可用的静态应用 | 查看 `enable_static_file`、`document_root` 及静态首页，确认根目录在项目内。 |
| 终端有服务，窗口一直打不开 | 看 `runtime/logs/desktop.log`，再访问打包时选择的回环地址。核对端口占用、路由、域名和首页状态，首页须在约 30 秒内返回 2xx。 |
| 浏览器能打开，成品提示缺少扩展 | 确认使用目标平台对应的 Desktop Micro，自定义 SFX 需要编译 `rcdesktop`。 |
| Mac 上只能从终端启动 | 交给 Finder 的入口是 `.app`。Windows 交叉构建可从 `.app.zip` 解压到可写目录。 |
| 目标机缺少图形运行库 | 按平台表安装对应运行库后再试。若程序在 PHP 启动前就被系统拦截，也要查看系统启动提示。 |
