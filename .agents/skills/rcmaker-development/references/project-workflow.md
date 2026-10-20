# HTTP 项目开发流程

## 项目目录

| 路径 | 职责 |
| --- | --- |
| `apps/<app>/controller` | 控制器和 HTTP 编排 |
| `apps/<app>/<responsibility>` | 该应用专属的模型、启动类、数据库和 HTTP 协作代码；中间件除外 |
| `apps/functions.php` | 默认自动加载的项目公共函数 |
| `PROJECT_CONTEXT.md` | AI 开发进度、关键决策、验证和下一步的跨模型交接记录；根目录文件的明确例外 |
| `data` | 应用持久资料、运行依赖的文件型数据库，以及所有不属于应用运行结构的 AI 测试、脚本、SQL、文档和生成文件 |
| `config/app.php` | 应用、域名、路由、静态根目录和进程绑定 |
| `config/route.php` | 自定义路由 |
| `config/middleware.php` | 全局、应用和静态中间件 |
| `support/middleware` | 全部中间件实现；作用范围由 `config/middleware.php` 配置 |
| `support/<responsibility>` | 多应用共享、产品级统一或独立进程使用的全局能力 |
| `view` | 模板文件 |
| `public` | 公共静态资源 |
| `runtime` | 可清理、可重建的日志、缓存、Session、编译结果和临时数据 |

先阅读目标应用相邻代码，保持其命名、响应 envelope、异常和服务分层。rcmaker 默认命名空间前缀是 `app`，不是 `apps`。

## 自定义能力的目录约束

框架确实没有对应能力时，可以新增业务实现，但不能改变 rcmaker 的目录组织方式：

这里的“自定义能力”指新增框架级封装，不是要求框架预先实现业务逻辑。业务流程本来就应在应用中实现，但其输入、数据访问、响应等边界仍复用组件。

建文件前回答：现有文件能否承载？属于哪个应用？是否有真实共享调用方？是不是运行所需文件？只创建答案所需的目录，不生成整套空的 `services/repositories/managers/utils` 层级。用户指定路径优先；维护旧项目时不要借修一个问题全面搬目录。

| 新增内容 | 应放位置 |
| --- | --- |
| 应用控制器 | `apps/<app>/controller/` |
| 单应用专属的数据模型、领域对象、业务对象和协作对象 | `apps/<app>/model/` |
| 单应用专属启动类、数据库和 HTTP 协作代码 | `apps/<app>/bootstrap/`、`database/`、`http/` |
| 所有中间件实现 | `support/middleware/`；不按应用建立中间件目录 |
| 无状态、职责单一的公共方法 | `apps/functions.php`；拆分时放 `apps/<name>_functions.php` 并登记到 `config/autoload.php` |
| 应用技能、本地数据库、知识文档和持久资料 | `data/` 下按职责分目录，根路径使用 `phar_path() . '/data'` |
| SQLite 等实际数据库文件 | `data/database/`；包括 `-wal`、`-shm` 等伴随文件，不放 `runtime/` 或框架代码目录 |
| 多应用真实共享或产品级统一能力 | `support/<responsibility>/`；较多时继续按领域分类 |
| 独立进程、跨应用中间件、队列消费者和定时任务 | `support/` 下对应职责目录 |
| 配置 | `config/` |
| 模板、前端构建产物、静态文件 | `view/`、`public/` |
| AI 创建的自动化测试、夹具、诊断程序 | `data/tests/`，用途明确时也不改放根级 `tests/` |
| AI 创建的脚本和辅助工具 | `data/scripts/`，用途明确或长期保留时也不改放 `tools/`；不得写入根级 `scripts/` |
| SQL 文件 | 应用迁移放 `apps/<app>/database/`，产品级共享迁移可放 `support/database/`；其他放 `data/sql/` |
| 非官方说明、参考资料 | `data/docs/` |
| 其他辅助文件和生成物 | `data/generated/` 或 `data/` 下语义更明确的新子目录 |

项目根目录不是通用源码目录。除框架既有入口、Composer/项目清单、AI 工具入口、必须维护的 `PROJECT_CONTEXT.md` 以及用户明确要求的仓库级文件外，不在根目录新增文件。`PROJECT_CONTEXT.md` 的读取、更新和交接方式见 [project-context.md](project-context.md)，其他辅助文档仍放 `data/docs/`。尤其禁止生成根级 `test.php`、`demo.php`、`service.php`、下载结果、数据库文件或调试输出。若现有目录不能承载需求，应先说明原因并沿用项目命名方式创建职责目录，而不是退回根目录。

先判断文件是否属于应用运行所需的框架职责：控制器、模型、中间件、配置、应用迁移、视图、静态资源等运行代码和资源进入对应框架目录；AI 创建的测试、脚本、SQL、内部文档、样例、诊断和生成文件不属于运行结构，无论用途是否明确都进入 `data/<分类>/`。文件型数据库属于持久数据这一明确例外：即使运行依赖，也进入 `data/database/`。开发人员本次明确指定其他路径时可以单次特许；该例外不自动延续到其他文件、后续任务或框架复用等其他规则。

## data 与 runtime

应用自己的 AI 技能库、本地数据库、知识文档和其他持久资料放在 `data/`。SQLite 等文件型数据库即使是项目运行必需数据，也必须放在 `data/database/`，其 `-wal`、`-shm` 等伴随文件与主数据库一起保存。`apps/<app>/database/` 和 `support/database/` 只保存迁移器与数据库基础设施代码，不保存实际数据库文件。

AI 创建且不属于应用运行结构的辅助文件也统一进入 `data/`，不再以“用途是否明确”区分：测试放 `data/tests/`，脚本放 `data/scripts/`，SQL 放 `data/sql/`，说明放 `data/docs/`，其他生成物放 `data/generated/`。AI 可以继续按实际用途创建命名清楚的子目录，但不能把已有固定职责的生产代码转移到这里。

```php
$dataPath = phar_path() . '/data';
```

目录不存在时由应用递归创建。源码模式下它指向项目 `data/`，二进制模式下指向可执行文件旁的 `data/`。禁止改用 `base_path()`、`BASE_PATH`、`getcwd()` 或自行判断 PHAR。

`runtime/` 只保存可清理、可重建的运行状态；`data/` 保存持久应用数据，不得随清缓存、重启、升级或重新部署删除。已有项目若已经把数据库放在其他位置，未经开发人员明确要求不得擅自迁移。

`scripts/` 是只读的传统兼容目录，随时可能删除。不得在其中新增、修改或生成文件，新功能也不得依赖它；AI 创建的新脚本统一放入 `data/scripts/`。

## 公共函数与 Service

`config/autoload.php` 已默认加载 `apps/functions.php`。格式化、标识转换、领域值计算等无状态、职责单一的小逻辑可直接写成公共函数，不要为几个独立方法在 `service` 下建立多个类。

函数较多时可按职责拆成 `apps/order_functions.php`、`apps/report_functions.php` 等文件，并统一登记到 `config/autoload.php`；不要在控制器、中间件或进程中零散 `require`。公共函数使用清晰的项目或领域前缀避免命名冲突，并提供准确的 PHPDoc 和使用说明。

涉及完整领域流程、多个依赖协作、受控状态或事务边界时继续使用 Service。公共函数不是绕过框架能力的入口，函数内部仍必须使用 rcmaker Validator、AutoForm/SDB/DB、`curl()`、缓存等现有组件。

先检索相邻控制器、任务和公共函数中的同类逻辑；共享的是稳定业务行为，不是为了少几行代码硬合并不相关流程。不要为一个已存在的组件再造 `DatabaseManager`、`HttpClient` 或通用 CRUD 包装层。确需封装时写清它新增的业务契约，保持框架调用可追踪。替换实现后移除本次产生的死代码和重复入口，不以“以后可能有用”保留双轨逻辑。

人工审查本次变更应能迅速回答：路由在哪、验证和授权在哪、调用了哪个组件、事务归谁、文件归谁、错误如何返回。辅助文件不能被生产入口引用；`index.php` 只作必要装配，不堆业务分支、一次性数据修复或历史兼容补丁。

## 应用代码与全局 support

代码首先按实际使用范围归属，再按技术职责分目录。只被一个应用使用的普通代码统一放在 `apps/<app>/`：模型和业务对象进入 `model/`，启动类进入 `bootstrap/`，迁移器和数据库基础设施进入 `database/`，HTTP 协作代码进入 `http/`。命名空间与目录保持一致，例如 `app\api\database`。

中间件遵循 rcmaker 固定结构，不适用上述普通归属规则。所有中间件类都放在 `support/middleware/`；通过 `config/middleware.php` 的全局、应用和静态配置决定执行范围。即使中间件只服务 API 应用，也不创建 `apps/api/middleware/`。

不要因为代码的技术角色叫 Bootstrap、Database、HTTP 或 Security，就直接创建 `support/bootstrap`、`support/database`、`support/http` 或 `support/security`。只有满足以下任一条件时才进入 `support/`：已经存在多个应用调用方；它是整个产品统一使用的基础设施；它服务独立进程而不属于某个应用。创建新 `support/*` 目录前必须在能力映射中列出对应证据。

应用专属 Bootstrap 放在 `apps/<app>/bootstrap/`，并在 `config/process.php` 中通过所属 `type=app` 进程组的 `bootstrap` 配置加载。全局 `config/bootstrap.php` 只加载每个 APP 都需要的启动能力。如果一个进程组承载多个应用，追加的 Bootstrap 会作用于该组内进程，必须确认对组内所有应用都安全。

大型项目的全局能力不得平铺堆积。应按稳定业务领域继续拆分，例如 `support/service/auth/`、`support/database/migration/`，并让命名空间与目录一致。分类按业务领域，而不是使用 `Helper`、`Common`、`Misc` 等难以判断归属的名称。

例如，产品级 `MigrationRunner` 被维护入口、多个应用和统一数据库迁移共同使用时，保留在 `support/database/` 有明确依据；若某个迁移器只服务 API 应用，则应放入 `apps/api/database/`。同理，只有所有 APP Worker 都需要的连接策略才适合 `support/bootstrap/`，单应用策略应回到该应用并按进程组加载。

## 人工审查友好的代码

AI 生成的代码首先要让开发人员能读懂、能维护、能审查：

- 每个新增或修改的类使用 PHPDoc 说明职责、所属层次和典型用法。
- 每个新增或修改的方法说明用途与调用方式；公开方法同时说明参数、返回值、异常和必要示例，私有方法说明在内部流程中的作用。
- 保留正常缩进、换行、空白和清晰命名，不输出压缩式 PHP，不把多个业务步骤塞在一行。
- 复杂逻辑拆成有业务名称的小方法；注释重点解释原因、约束、状态和边界，不逐句翻译代码。
- 文档、PHPDoc、测试示例与实现同步更新，示例遵守 rcmaker 组件复用规则。

审查新增代码时，应能从类注释理解用途，从公开方法注释知道如何调用，再顺着清晰的方法拆分理解实现，而不需要先运行代码或猜测变量含义。

## 选择路由模式

rcmaker 支持自动寻址和自定义路由：

- 自动寻址由 `config/app.php` 的 `route` 控制。
- 自定义路由由 `with_custom_route` 控制，规则在 `config/route.php`。
- 启用自定义路由后，匹配顺序是：自定义路由 -> 自动寻址 -> fallback/404。

自动寻址适合后台和快速 CRUD；公开 API 推荐使用明确的自定义路由和 HTTP 方法。

```php
<?php

use RC\Route;

Route::get('/users/{id:\d+}', [app\api\controller\user::class, 'detail']);
Route::post('/users', [app\api\controller\user::class, 'create']);

Route::group('/admin', function () {
    Route::get('/users', [app\admin\controller\user::class, 'index']);
})->middleware([
    support\middleware\AdminAuth::class,
]);
```

支持 `get/post/put/patch/delete/head/options/add/any/group/fallback`。不要把所有公开 API 都写成 `Route::any()`。路由参数从控制器第二个参数开始传入，也会写入 GET 参数。

## 控制器模板

```php
<?php

namespace app\api\controller;

use RC\Request;

class user
{
    public function detail(Request $req, $id)
    {
        $id = validator()->check($id, [
            'rule' => 'pint',
            'name' => '用户ID',
        ]);

        $user = $req->AF([
            'type' => 'get',
            'table' => 'users',
            'id' => $id,
            'index' => 'id',
            'name' => '用户',
        ])->handle();

        return $req->json([
            'code' => 0,
            'msg' => 'ok',
            'data' => $user,
        ]);
    }
}
```

要求：

- Request 是第一个参数；路由参数随后。
- 输入使用 `$req` 与 Validator。
- 数据库按 AutoForm -> SDB -> 复杂 SQL 才 DB 的层级选择；标准 CRUD、列表和分页使用 AutoForm。
- JSON 使用 `$req->json()`，不要手工编码。
- 业务错误遵循项目已有 code 和 HTTP 状态约定。
- 当前 AutoForm 的 `id + index` 会先执行存在性检查，不存在时可能直接抛异常，而非等 `handle()` 返回空值。沿用项目异常映射；需要精确 404 时核对当前版本的错误契约，不能把数据库故障等所有异常统统转为“未找到”。
- 控制器对象在 CLI 下可能复用，不在属性中保存请求临时状态，也不依赖构造函数做“每请求初始化”。

## 请求 API

```php
$query = $req->get();
$keyword = $req->get('keyword', '');
$post = $req->post();
$name = $req->post('name', '');
$rawBody = $req->rawBody();
$authorization = $req->header('authorization', '');
$cookie = $req->cookie('theme', 'light');
$file = $req->file('upload');
$host = $req->host(true);
$method = $req->method();
$path = $req->path();
$ip = $req->ip();
```

使用 `$req->acceptJson()`、`expectsJson()`、`isAjax()` 等判断请求偏好。业务代码原则上不读取 PHP 超全局变量，也不直接依赖底层 Workerman/Swoole 请求。

上传文件必须验证大小、MIME、扩展名和文件名，在当前请求内移动到允许目录。CLI 和 FPM 的上传大小限制来源不同，见 `.agents/doc/md/request.md`。

## 响应 API

```php
return $req->json($data);
return $req->response($body, 200, ['X-App' => 'rcmaker']);
return $req->xml($xml);
return $req->jsonp($data, 'callback');
return $req->redirect('/login', 302);
return $req->V('user/detail', ['user' => $user]);
return $req->response()->file($path);
return $req->D($path, $downloadName);
```

设置 JSON HTTP 状态：

```php
$response = $req->json(['code' => 422, 'msg' => '参数错误']);
$response->withStatus(422);
return $response;
```

需要 Header 时使用响应对象 `withHeader()` / `withHeaders()`。需要 Cookie 时使用响应对象 `cookie()` 或 `$req->SC()`。不要直接 `header()`、`echo`、`setcookie()`、`readfile()`。

## 中间件

中间件标准结构：

```php
namespace support\middleware;

class Auth
{
    public function handle($request, callable $next)
    {
        $userId = $request->token()->get('user_id');
        $request->user_id = $userId;

        $nextResponse = $next($request);
        $response = $nextResponse instanceof \RC\Http\Workerman\Response
            ? $nextResponse
            : $request->response($nextResponse);
        $response->withHeader('X-App', 'rcmaker');
        return $response;
    }
}
```

执行顺序：

```text
全局中间件 -> 应用中间件 -> 路由中间件 -> 控制器
```

同组中间件按洋葱模型执行。静态请求是全局中间件 -> 静态中间件 -> 静态响应。

Request 自定义属性适合在同一次请求内共享用户、租户或追踪信息，框架会在请求开始/结束清理。跨请求状态必须进入 Session、Cache、Redis 或数据库。中间件对象会复用，不把 Request、Response 或用户信息存入对象属性/静态属性。

## 视图

视图配置在 `config/view.php`，支持 Raw 以及项目安装的 Smarty、Think、Blade、Twig 等引擎：

```php
return $req->V('user/detail', [
    'user' => $user,
]);
```

使用项目已配置的模板引擎，不在控制器手工 `include`。模板输出默认按引擎规则处理，用户内容要正确转义。模板引擎实例在 CLI 下可能复用，修改配置或依赖后重启服务。

## 异常和错误

- 通用异常处理配置在 `config/exception.php`，实现放在 `support/exception`。
- 业务可预期错误按项目 envelope 返回；系统异常让统一异常处理接管或捕获后转换为安全响应。
- 生产环境不返回堆栈、凭据、SQL、绝对路径或上游敏感响应。
- Token 鉴权失败优先捕获 `RC\Exception\AuthException`。
- 不用大范围 `catch (\Throwable)` 把所有错误伪装成成功；若捕获，保持正确 HTTP 状态并记录必要上下文。

## 配置

- 环境差异放 `.env`，通过 `rcEnv($name, $default)` 和项目配置读取。
- 环境值通常起始为字符串，布尔值和整数显式转换。
- 不默认生产密钥，不把端口、路径和凭据硬编码进业务代码。
- 不假设其他框架的 `config()` helper 存在；先搜索当前项目和 rcmaker 源码。
- 配置、路由、bootstrap、中间件或进程变化后重启相关 Worker。

## HTTP 功能检查

1. 路由方法、参数约束和应用归属正确。
2. 输入只通过 Request 获取并已验证。
3. 使用框架数据层和组件。
4. JSON、文件、下载、重定向使用 Response 能力。
5. 中间件没有跨请求可变状态。
6. HTTP 状态、Header、CORS、Cookie 和错误信息正确。
7. 运行 `php -l`、相关测试，并通过真实引擎请求验证。

详细文档：`.agents/doc/md/apps.md`、`controller.md`、`route.md`、`request.md`、`response.md`、`middleware.md`、`view.md`、`exception.md`。
