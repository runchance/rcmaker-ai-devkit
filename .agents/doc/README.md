<section class="rc-cover">
  <div class="rc-cover-copy">
    <h1>rcmaker 开发手册</h1>
    <p class="rc-cover-lead">用 PHP 开发接口和多应用服务，再把项目打包为命令行程序或原生窗口。</p>
    <div class="rc-cover-actions">
      <a class="rc-primary-link" href="#/md/quick-start">开始使用 <span aria-hidden="true">↗</span></a>
      <a class="rc-secondary-link" href="#/md/desktop">打包桌面应用 <span aria-hidden="true">→</span></a>
    </div>
    <div class="rc-cover-details">
      <span>PHP 8.5.12+</span>
      <span>Linux / Windows / macOS</span>
      <span>Apache 2.0</span>
    </div>
  </div>
  <figure class="rc-cover-visual">
    <img src="./img/rcmaker-hero.svg" alt="从 PHP 项目开发、应用运行到独立程序交付的示意图">
  </figure>
</section>

## 常用入口

<div class="rc-entry-index">
  <a href="#/md/quick-start" class="rc-entry">
    <span class="rc-entry-type">入门</span>
    <strong>安装与启动</strong>
    <span class="rc-entry-detail">准备环境，创建项目，启动第一个服务。</span>
    <span class="rc-entry-arrow" aria-hidden="true">↗</span>
  </a>
  <a href="#/md/guides/api-service" class="rc-entry">
    <span class="rc-entry-type">开发</span>
    <strong>编写一个 API</strong>
    <span class="rc-entry-detail">从请求参数到数据查询与 JSON 响应。</span>
    <span class="rc-entry-arrow" aria-hidden="true">↗</span>
  </a>
  <a href="#/md/guides/frontend-delivery" class="rc-entry">
    <span class="rc-entry-type">前端</span>
    <strong>接入网站或管理后台</strong>
    <span class="rc-entry-detail">沿用已有技术栈，管理静态资源和接口。</span>
    <span class="rc-entry-arrow" aria-hidden="true">↗</span>
  </a>
  <a href="#/md/interact" class="rc-entry">
    <span class="rc-entry-type">交付</span>
    <strong>构建可执行程序</strong>
    <span class="rc-entry-detail">打包项目、选择组件，生成独立程序。</span>
    <span class="rc-entry-arrow" aria-hidden="true">↗</span>
  </a>
  <a href="#/md/desktop" class="rc-entry rc-entry-desktop">
    <span class="rc-entry-type">v1.1.0</span>
    <strong>打包桌面应用</strong>
    <span class="rc-entry-detail">选择静态首页，生成 Windows、Linux 或 macOS 桌面程序。</span>
    <span class="rc-entry-arrow" aria-hidden="true">↗</span>
  </a>
  <a href="#/md/directory" class="rc-entry">
    <span class="rc-entry-type">目录</span>
    <strong>组织项目文件</strong>
    <span class="rc-entry-detail">创建应用、编写公共模型，安排测试与运行日志。</span>
    <span class="rc-entry-arrow" aria-hidden="true">↗</span>
  </a>
</div>

## 安装与运行

确认 PHP 版本不低于 **8.5.12**，并已安装 Composer。在空目录中执行：

```shell
mkdir my-app
cd my-app
composer require runchance/rcmaker-php
php index.php start
```

首次安装会提示初始化项目。允许 Composer 插件并确认即可；如果安装时跳过了初始化，执行 `php vendor/bin/rcmaker init`，再运行 `composer dump-autoload`。默认服务地址为 `http://127.0.0.1:8680/`。

没有安装 PHP？从 [安装与启动](md/install.md) 选择对应平台的步骤。`.env` 只保留必要的启动设置，其他选项可以从 `.env.example` 按需取用。

## 按工作内容查文档

<div class="rc-topic-columns">
  <div>
    <h3>开发应用</h3>
    <p><a href="#/md/concepts/architecture">框架架构</a> · <a href="#/md/controller">控制器与路由</a> · <a href="#/md/db/model">模型</a> · <a href="#/md/middleware">中间件</a></p>
  </div>
  <div>
    <h3>管理运行环境</h3>
    <p><a href="#/md/app-process">应用进程组</a> · <a href="#/md/concepts/lifecycle">请求处理</a> · <a href="#/md/static-directory">静态资源</a> · <a href="#/md/upgrade">部署与升级</a></p>
  </div>
  <div>
    <h3>使用框架组件</h3>
    <p><a href="#/md/module/autoform">AutoForm</a> · <a href="#/md/module/token">Token</a> · <a href="#/md/module/cache">缓存</a> · <a href="#/md/reference/api-contracts">接口参考</a></p>
  </div>
  <div>
    <h3>发布应用</h3>
    <p><a href="#/md/interact">独立程序</a> · <a href="#/md/build-components">按需打包</a> · <a href="#/md/directory">文件存储</a> · <a href="#/md/legacy">升级已有项目</a></p>
  </div>
</div>

## 项目文件与运行数据

项目中的 `apps/`、`config/` 和 `public/` 由开发者维护；依赖由 Composer 管理。常驻服务处理多次请求时，不要在控制器或单例中保留当前用户的信息。上传文件、数据库和需要长期保存的资料，放在可执行程序外的 `data/` 目录。

这些约定分别在 [项目目录](md/directory.md)、[请求处理](md/concepts/lifecycle.md) 和 [框架架构](md/concepts/architecture.md) 中详细说明。

<aside class="rc-doc-footer">rcmaker 使用 Apache License 2.0 开源。<a href="https://github.com/runchance/rcmaker-php">查看源代码</a>。旧版分离包已停止维护，历史资料仅供迁移时查阅。</aside>
