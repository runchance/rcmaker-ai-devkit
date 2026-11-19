# 常用接口

这里列出常用方法的调用方式、返回结果和注意事项。完整参数请查对应组件手册；版本有差异时以当前安装的框架源码为准。

## Web 请求与输出

| 入口 | 返回或效果 | 使用边界 |
| --- | --- | --- |
| `$req->get('id', 0)` / `post()` | 请求参数值 | 属于外部输入，写库前交给 Validator 或 AutoForm |
| `$req->header('accept', '')` / `cookie()` | Header 或 Cookie | 不把 Header 名称当任意服务器环境变量 |
| `$req->file('upload')` | 上传文件对象 | 校验大小、类型和目标路径后才移动 |
| `$req->json($data)` | 框架响应对象 | 直接返回，不手工 `echo json_encode()` |
| `$req->response($body, 200, [])` | 响应对象 | 状态码与 Header 走框架发送链 |
| `$req->redirect('/login')` | 重定向响应 | 用户来源的目标地址需独立校验 |
| `$req->session()` | 本次请求的 Session | 用后由框架负责提交；不能放入单例 |

## 数据、身份和外部服务

| 入口 | 主要能力 | 生命周期 / 失败处理 |
| --- | --- | --- |
| `validator()->input($data, $rules)` | 逐字段校验并返回规范化数据 | 默认失败抛异常；传入错误回调时数据校验失败可返回 `false` |
| `$req->AF($options)` | 标准 CRUD、列表、分页、字段规则 | 每次操作创建自己的表单对象，事务按 AutoForm 契约管理 |
| `$req->SDB()` | 常用查询链 | 查询条件可变；`table()` 开启新查询，不跨请求共享对象 |
| `DB()` | 选定数据库引擎的原生能力 | 数据库 bootstrap 由框架负责，不在业务中重复 `start()` |
| `cache()` / `redis()` | 缓存或 Redis 数据结构 | 按已配置的驱动与连接工作；跨 Worker 不共享 PHP 对象 |
| `token($req, $guard)` | JWT 签发、校验与刷新 | guard 和签名密钥必须配置；单设备登录按 guard 配置使用缓存 |
| `curl()` / `curl(true)` | 单请求 / 并发 HTTP | 每次创建客户端；同一实例复用时需处理残留 Header、Cookie |
| `queue('default')` | 投递 Redis 队列消息 | 常驻服务内支持异步发送；`send()` 不返回成功布尔值，消费没有 ACK |
| `mailer()` | 新的邮件实例 | 一封邮件使用一个对象，不把消息状态留到下一请求 |

## 数据库返回值

`SDB()` 的读取失败不能当成“没有记录”：查询失败严格检查 `=== false`，单条没有匹配通常返回 `null`，多条没有匹配返回空数组。`update()` / `delete()` 的返回值也不必然等于受影响行数。详见 [SDB](md/db/sdb.md)。

`AutoForm` 建立在 SDB 和 Validator 之上，适合标准表单与列表；复杂查询用 SDB，数据库方言和引擎特殊能力再使用 DB。必要时检查数据库驱动、锁和事务语义，不能把不同数据库当作完全相同的实现。

## 使用注意

- 不在控制器里调用 `Medoo::start()`、`Think::start()` 或 `Laravel::start()`；在 `config/bootstrap.php` 或所属进程组配置好启动类。
- 不把 `View::assign()` 当作请求上下文。它只在下一次同步渲染时消费；如果提前返回 JSON，需要按视图驱动约定清理。
- 不每次请求重新解析 `.env`、扫描路由或预热静态目录。应用配置通常在 Worker 启动时加载。
- 不将 `phar://` 中的文件当作可写业务存储。使用 `phar_path() . '/data'` 放持久文件。

相关手册：[请求](md/request.md)、[响应](md/response.md)、[验证器](md/module/validation.md)、[自动表单](md/module/autoform.md)、[Token](md/module/token.md)、[Curl](md/module/curl.md)、[队列](md/queue.md)。
