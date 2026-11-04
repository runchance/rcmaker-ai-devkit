# 路由

框架保留自动控制器寻址、Query 寻址和 FastRoute 自定义路由，业务使用 RC\Route 声明，不自行实现另一套路由器。

## 开关与寻址

把需要的字段合并到已有 config/app.php，保留其他配置：

```php
$routingSettings = ['route' => true, 'with_custom_route' => true];
```

| 配置/模式 | 用法 |
| --- | --- |
| route=true | 常规 /控制器/方法；多应用规则见[多应用](md/apps.md) |
| route=false | 旧 Query 寻址，例如 /?a=index&c=Profile&m=show |
| with_custom_route=true | 先尝试 config/route.php 的显式规则 |

route=false **不是“只允许自定义路由”**，仍可能通过 Query 到达控制器。单条路由鉴权不自动保护同一控制器的 MVC/Query 入口，跨入口规则放[应用/全局中间件](md/middleware.md)。

## 可直接使用的声明

config/route.php，下面的 Profile 类及 ApiAuth 中间件分别见后文和[中间件](md/middleware.md)：

```php
<?php
use RC\Route;

Route::get('/ping', static function ($req) {
    return $req->json(['message' => 'pong']);
});
Route::get('/user/{id:\d+}', [\app\index\controller\Profile::class, 'show']);

Route::group('/private', static function () {
    Route::get('/user/{id:\d+}', [\app\index\controller\Profile::class, 'show']);
})->middleware(\support\middleware\ApiAuth::class);

Route::get('/manual', ['__static__', public_path() . '/manual.txt'])
    ->middleware(\support\middleware\ApiAuth::class);

Route::fallback(static function ($req) {
    return $req->json(['error' => 'not_found'])->withStatus(404);
});
```

apps/index/controller/Profile.php：

```php
<?php
namespace app\index\controller;

/** 演示路径参数；真实用户数据仍须做认证及资源归属校验。 */
class Profile
{
    /** 路由参数从第二个形参传入，始终校验实际路径值。 */
    public function show($req, $id)
    {
        $id = validator()->check($id, ['rule' => 'pint', 'range' => [1, PHP_INT_MAX]]);
        return $req->json(['id' => $id]);
    }
}
```

正则只控制路径形状，不代替数值边界和业务权限。路径参数也会合并进 get() 的候选值，但同名真实 Query 参数优先；例如 /user/42?id=99 的形参 $id 是 42，get('id') 可为 99。权限判断和查询必须统一使用校验过的同一个业务值，不能混用来源。

控制器方法还须适合自动寻址入口；此例 show 必须有路径 ID，因此不要把 Query/MVC 的“方法存在”当成该动作必然能无参调用。真实项目按需要提供独立动作或统一输入约定。

## 匹配顺序与 405

非 static_only 应用按以下顺序处理：

```text
显式自定义路由
-> 普通公开文件
-> MVC / Query 控制器寻址
-> fallback / 404
```

显式规则优先于同名公开文件，不能用 public 中同名文件跳过该规则的鉴权。已匹配资源但方法不支持时，返回 405 和 Allow，不落到 MVC/fallback；全局、应用和路径中间件仍可包围该错误响应。GET 可按 FastRoute 约定回退处理 HEAD，正文由响应层省略。

fallback 是最终兜底，不阻止有效控制器/文件；它也执行相应全局、应用和路径策略。自定义 fallback 返回 JSON 时要设置真实 404，不能只在正文写 code=404。

## 方法、参数与可选片段

| 入口 | 含义 |
| --- | --- |
| get/post/put/patch/delete/head/options | 明确的单个请求方法 |
| add(['GET', 'POST'], path, callback) | 多个方法 |
| any(path, callback) | GET、POST、PUT、DELETE、PATCH、HEAD、OPTIONS |
| /user/{name} | 单段参数 |
| /page/{path:.+} | 多段参数 |
| /user[/{name}] | 尾部可选参数 |

可选片段必须位于路由末尾，/user[/{id}]/edit 不是有效可选写法。不要为了省配置给所有写接口使用 any。新增、修改路由和鉴权配置后重载/重启，不在业务请求中热修改。

## 分组与原生 Collector

分组共用路径前缀与外层到内层中间件，单条规则的策略不污染邻居。原生 Collector 声明也保留父级策略：

```php
use RC\Route;
use FastRoute\RouteCollector;

Route::group('/native', static function (RouteCollector $routes) {
    $routes->get('/user/{id:\d+}', [\app\index\controller\Profile::class, 'show']);
    Route::get('/ping', static function ($req) {
        return $req->json(['message' => 'native-pong']);
    });
})->middleware(\support\middleware\ApiAuth::class);
```

原生 get/addRoute/addGroup 保持无返回值约定，要链式 middleware 用 RC 声明返回对象。失败组不会因为配置捕获异常而让部分规则无鉴权继续执行。重复规则、无效正则及错误中间件会明确报错，不悄悄忽略。

## 应用、静态映射与权限

自定义控制器回调仍遵守应用归属、域名和 bind_process，不因声明在同一个 route.php 就能跨进程调用其他应用。闭包使用当前应用上下文，不是单独的应用沙箱；业务不要自行跨应用读取私有数据。

静态路由文件必须在有效 document_root 内，资源路径用 public_path()。/manual 的鉴权**不会隐藏 /manual.txt 原始公开 URL**；敏感文件优先放外部 data 并经控制器鉴权后下载，或配置覆盖整个公开目录的静态/路径策略。

static_only 应用跳过自定义路由和 MVC，并关闭静态 PHP；普通静态文件的中间件与控制器链不完全相同，详见[中间件顺序](md/middleware.md)。Nginx/Apache 直接返回的静态文件不会进入 PHP 路由。

底层参数与 HEAD 规则依据 [FastRoute 1.3.1 原生 API](https://github.com/nikic/FastRoute/blob/1.3.1/README.md)，RC 只在适配层增加应用和策略信息。
