# 视图与模板

前后端分离项目可以使用[独立静态应用](md/static.md)；需要服务端 HTML 时继续使用框架 view() / V()。模板按需加载，不参与普通 JSON 请求，也不要求另起前端服务。

## 引擎选择

| handler | 当前集成/验证版本 | 安装方式 |
| --- | --- | --- |
| RC\Helper\View\Raw | 原生 PHP | 默认内置 |
| RC\Helper\View\Smarty | Smarty 5.8.5 | 内置，同版本 Composer 优先 |
| RC\Helper\View\ThinkPHP | ThinkTemplate 3.0.2 | 内置，同版本 Composer 优先 |
| RC\Helper\View\Twig | Twig 3.30.0 | Composer 可选 |
| RC\Helper\View\Blade | Illuminate View 13.40.0 | Composer 可选 |

这些是当前适配的稳定版本，不表示任意新版本都零差异。只使用所需引擎，Twig/Blade 不必同时安装：

```shell
composer require twig/twig:3.30.0
composer require illuminate/view:13.40.0
```

已验证的 Illuminate View 13.39.0 继续兼容，无需仅因升级框架而强制更新已有锁文件。

旧 jenssegers/blade 不再是当前适配入口；它依赖旧 Illuminate，已有项目先检查约束再迁移。不要为模板安装整套 Laravel。

## Raw：最小例子

config/view.php：

```php
<?php
return [
    'handler' => \RC\Helper\View\Raw::class,
    'suffix' => 'html',
    'options' => [],
];
```

view/index/profile.html：

```php
<h1><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></h1>
```

index 应用控制器动作中，$req 由框架传入：

```php
return $req->V('profile', ['name' => '<Tom>']);
```

读取 view_path()/index/profile.html，输出转义后的名字。入口不加后缀，支持 account/profile 子目录；应用来自已解析的请求上下文。自定义闭包路由不应凭空假定应用目录，优先转到所属应用控制器。

Raw 不自动转义。模板、include 和编译产物都应视为可信可执行代码，不是允许用户上传模板的沙箱。

配置本机模板和编译目录时保留真实路径：Windows 的 `\` 是分隔符，Linux 的字面 `\` 可能属于目录名，框架不会把 `views\` 裁成相邻的 `views`。模板入口仍写 `account/profile` 这样的逻辑相对路径，不接受 `..`、URL 或越界的子链接。兼容处理在 RC 层，第三方源码保持原样。

## Smarty、ThinkTemplate、Twig 与 Blade

切换 handler，不改变控制器调用。每个引擎的配置只使用对应选项，不能把上一引擎的 options 原样搬过去。

Smarty 配置，下面使用显式模板转义：

```php
<?php
return ['handler' => \RC\Helper\View\Smarty::class, 'suffix' => 'html', 'options' => []];
```

```smarty
<h1>{$name|escape}</h1>
```

ThinkTemplate 配置：

```php
<?php
return ['handler' => \RC\Helper\View\ThinkPHP::class, 'suffix' => 'html', 'options' => []];
```

```html
<h1>{$name}</h1>
```

Twig 配置，编译缓存可按需要指向外部运行目录：

```php
<?php
return ['handler' => \RC\Helper\View\Twig::class, 'suffix' => 'html', 'options' => []];
```

```twig
<h1>{{ name }}</h1>
```

Blade 配置，模板文件改为 view/index/profile.blade.php：

```php
<?php
return ['handler' => \RC\Helper\View\Blade::class, 'suffix' => 'html', 'options' => []];
```

```blade
<h1>{{ $name }}</h1>
```

Blade 支持原生布局、include、转义及显式注册的组件；这里只集成 Illuminate View，不提供 Laravel Application。依赖 app/session/CSRF/鉴权/翻译服务的指令不会凭空具备相应服务。类组件用自身的 $this->view()，不误用需要请求参数的 RC 全局 view()。

Smarty 3 升至 5 涉及命名空间、插件和配置迁移；不恢复 SmartyBC、模板 PHP 标签或任意 PHP 函数调用。详见 [Smarty 官方升级说明](https://smarty-php.github.io/smarty/stable/upgrading/)。Smarty 默认不全局自动转义，显式使用 escape；Twig/Blade 的原始 HTML 输出也需要审核。

## assign：只供下一次同步渲染

```php
\RC\Helper\View::assign('name', 'pending');
return $req->V('profile', ['name' => 'explicit']);
```

显式参数优先；赋值在渲染时消费，成功或失败都会清空。**这不是请求级存储或协程隔离。**如果中间件赋值后提前返回 JSON/重定向，没有调用渲染，暂存值不会自动因请求结束而消失。

确需在中间件中 assign 时，使用 finally 清理当前驱动，不要假定不存在的 View::clear()：

```php
$handler = \RC\Config::get('view', 'handler');
try {
    \RC\Helper\View::assign('name', 'temporary');
    return $next($req);
} finally {
    $handler::clear();
}
```

前提是使用本文框架驱动；自定义驱动要提供相同契约。只需一次渲染的数据优先直接传第二参数，不依赖全局暂存。不要把请求、用户身份或数据库连接保存在复用引擎及 configure 闭包中。

## 配置、缓存与单文件交付

| 项目 | 规则 |
| --- | --- |
| 输入模板 | 遵守 view_path()，未外置时可读当前运行 PHAR 内模板 |
| 编译/缓存 | 默认外部 runtime_path()/views，不写只读 PHAR 或公开目录 |
| 编译缓存 | 可复用代码，不等于按用户隔离的页面输出缓存 |
| Think 页面缓存 | 默认关闭；启用后必须正确区分应用、用户、语言等 cache_id |
| Blade options | 仅 cache_path、cache、check_timestamps、configure |
| configure | 用于注册原生插件/扩展，不捕获本次请求或私有用户数据 |

修改引擎、编译语法、options 或 Composer 依赖后，清理对应编译缓存并重启进程；不在每个请求中反复修改全局配置。异常交给框架处理，生产环境关闭 debug，不向用户暴露模板路径和堆栈。

Raw 的 html 文件可能含 PHP，但源码加密按 PHP 后缀收集；需要保护模板源码时使用 PHP 模板后缀并实际验证交付产物，不能因打成二进制就假定所有 HTML 中的 PHP 已加密。OPcache/JIT 根据目标运行时和业务测量配置，不把模板引擎升级宣传成无条件提速。
