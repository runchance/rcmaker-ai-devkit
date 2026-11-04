# 助手函数

助手只是框架组件的快捷入口，不是另一套实现。控制器内优先使用请求对象支持的映射；数据库、缓存等组件由框架 bootstrap 初始化，业务代码不调用 start()。

## 两种调用方式

下面两句等价，$req 是框架传入的 RC Request：

```php
return json($req, ['message' => 'ok']);
// 或：return $req->json(['message' => 'ok']);
```

**不是所有全局函数都能写成 $req->方法。**映射采用固定名称及大小写，例如 $req->SDB()、$req->AF()；validator()、curl()、cache()、xlsx() 等不在请求映射中，直接调用全局函数。完整列表见[请求对象](md/request.md?id=助手函数映射)。

下文示例是控制器动作中的代码体，不是独立脚本。非 HTTP 任务需要请求参数的数据库入口可用 SDB(null)，其他组件按各自手册使用。

## HTTP、会话与模型

这些全局助手的首个参数为请求对象，写成请求映射时省略它。

| 助手 / 别名 | 用途 | 详细说明 |
| --- | --- | --- |
| response() / R() | 指定正文、状态与响应头 | [响应](md/response.md) |
| json()、xml()、jsonp() | 创建对应格式响应；JSONP 传 PHP 值，不传预编码 JSON/脚本 | [响应](md/response.md) |
| redirect() | 返回重定向响应，目标地址来自可信业务规则 | [响应](md/response.md) |
| download() / D() | 返回可信服务端文件；不要直接接受客户端文件路径 | [响应与下载](md/response.md) |
| sessions() / S() | 不传 key 返回全部数据数组；传数组批量写入，传 key 读取 | [Session](md/session.md) |
| getcookies() / GC() | 读取客户端 Cookie，不把它当已认证身份 | [Cookie](md/cookie.md) |
| setcookies() / SC() | 保留旧批量 Cookie 接口；注意与响应 cookie() 的过期参数区别 | [Cookie](md/cookie.md) |
| view() / V() | 通过已配置引擎渲染视图 | [视图](md/view.md) |
| model() / M() | 每次创建模型对象，不在这里初始化 ORM | [应用模型](md/db/model.md) |
| autoForm() / AF() | 自动表单、校验及写入/状态操作 | [自动表单](md/module/autoform.md) |
| simple_database() / SDB() | 普通查询的统一数据库入口 | [SDB](md/db/sdb.md) |
| token() / T() | 获取已配置的鉴权 guard，签发前必须完成业务身份校验 | [Token](md/module/token.md) |
| sms() | 获取短信验证码组件；发送接口不能返回验证码明文 | [短信验证码](md/module/sms.md) |
| captcha() / C()、captchaCheck() / CC() | 图形验证码生成/校验 | [验证码](md/module/captcha.md) |
| captchaVerify()、captchaAsset() | 滑块验证及内置前端资源；最终业务还要消费一次性票据 | [验证码](md/module/captcha.md) |
| qrcode() / Q() | 生成二维码，支持可选 options 参数 | [二维码](md/module/qrcode.md) |
| pdf() / P() | 创建 PDF 组件对象 | [PDF](md/module/pdf.md) |

Cookie 的相对有效期/会话 Cookie，优先按响应页使用响应对象的 cookie()；不要仅因旧助手默认 expires=0，就把所有运行模式的语义理解为相同。

### 校验后查询

普通读取使用 SDB；表单写入优先自动表单，只有复杂 SQL 才使用底层 DB()。下面假定已有 products 表：

```php
$id = validator()->check($req->get('id'), ['rule' => 'pint', 'range' => [1, null]]);
$row = $req->SDB()->table('products')->where('id', $id)->find('id,name');
if ($row === false) {
    throw new \RuntimeException('Product lookup failed.');
}
if ($row === null) {
    return $req->json(['error' => 'not_found'])->withStatus(404);
}
return $req->json($row);
```

校验失败按框架异常流程处理；查询失败与没有记录不同。权限、租户和资源归属条件仍由业务补充，不把底层 SQL 错误返回客户端。

### 读取会话数据

```php
$session = $req->session();
$session->set('theme', 'dark');
return $req->json(['theme' => $session->get('theme', 'light')]);
```

请求的 session() 返回会话对象；sessions($req) / S($req) 返回全部数据数组，与 $session->all() 对应。不要把这两个入口混为一谈。会话保存由框架生命周期完成；登录时的会话轮换、并发边界见专页。

## 不需要请求参数的组件

以下入口直接调用全局函数，**不要擅自写成 $req->curl() 或 $req->cache()**。

| 助手 / 别名 | 用途 | 详细说明 |
| --- | --- | --- |
| validator() / VD() | 字段与上传校验；数据失败用严格 false 判断（配置了返回模式时） | [验证器](md/module/validation.md) |
| cache() | 选择已配置缓存驱动；后端失败不等于普通未命中 | [缓存](md/module/cache.md) |
| redis() / RD() | 获取指定引擎/连接 ID，不在请求中反复创建无限连接 ID | [Redis](md/db/redis.md) |
| database() / DB() | 复杂查询所需底层连接；各引擎 API 不相同 | [支持库](md/db/frame.md) |
| queue() | 获取队列连接；发送、重试和消费语义见专页 | [队列](md/queue.md) |
| curl() / curl(true) | 单请求 / MultiCurl 并发组；保留同一个实例并正确关闭 | [HTTP 客户端](md/module/curl.md) |
| mailer() / ML() | 创建邮件草稿；同一封邮件保留同一对象 | [邮件](md/module/mailer.md) |
| xlsx() / X() | 创建写入器；xlsx('reader') / X('reader') 选择旧读取包装器 | [Excel](md/module/excel.md) |
| pinyin() / PY() | 获取拼音组件，编码可选 | [拼音](md/module/pinyin.md) |
| stopwatch() | 创建具名计时事件，不能等同于进程净内存增长 | [计时](md/module/stopWatch.md) |
| rcEnv() | 读取框架配置环境值，不用它替换应用配置加载流程 | [应用配置](md/apps.md) |

### 调用外部接口

$serviceUrl 来自可信服务端配置，不直接使用任意客户端 URL。地址格式校验并不能防止 SSRF。

```php
$client = curl();
try {
    $client->setTimeout(5);
    $client->get($serviceUrl);
    if ($client->error) {
        throw new \RuntimeException('Remote service unavailable.');
    }
    return $req->json($client->response);
} finally {
    $client->close();
}
```

这是同步调用；多接口并发用 curl(true)，不表示开启了 Workerman 请求协程。邮件、队列、验证码等完整配置和失败处理保留在各自专页，不在助手页另造一套简化协议。

## 路径与文件

| 函数 | 含义 |
| --- | --- |
| base_path() | BASE_PATH；打包后通常是 PHAR 内部，只读 |
| phar_path() | 源码项目根；打包后为外部可执行文件所在目录 |
| public_path()、view_path()、ssl_path() | 尊重 app 对应配置；未配置时是 BASE_PATH 下相应目录，打包后可在 PHAR 内 |
| runtime_path() | 尊重 app.runtime_path，默认外部 runtime，存放可重建运行产物 |
| is_phar() | 判断是否从 PHAR 运行 |
| getFilesize($size, $decimals = 2) | 把字节数格式化为可读文本 |

业务数据库、文档、规则数据及 AI 产生的辅助文件放在外部 data/，不把持久数据当 runtime 缓存清理。路径用框架函数，不依赖当前工作目录：

```php
$directory = phar_path() . '/data/database';
if (!\RC\Config::mkdir($directory)) {
    throw new \RuntimeException('Cannot create application data directory.');
}
```

二进制默认排除 data/；外置内容须由部署准备或业务首次启动创建。public/view 默认可从包内读取，但不能把导出、上传或模板编译结果写回归档。导出放外部 runtime 或 data，并设置保留/清理策略；不要在异步文件响应尚未发送完成时立即删除文件。

TLS 私钥如果需要由操作系统读取，使用明确的外部部署路径；不要因为 ssl_path() 叫“ssl”，就假定它在打包后一定指向外部目录。详见[进程 TLS](md/process.md)。

## 生命周期边界

worker_bind()、cliCheck()、stopMaster()、opcache_clean()、rc_apply_memory_limit() 等服务于框架引导或维护，不是每个控制器动作都要调用的组件初始化步骤。启动/停止/重载使用统一 [CLI](md/cli.md)，不要在业务代码再次调用 Worker::runAll()。

`stopMaster()` 在 Linux 活动 Workerman 子进程内停止整个主进程及所属进程，目标取自原生运行状态，不依赖可改写的 PID 文件；它不是单个子进程的平滑回收，也不承诺请求排空。没有活动 worker 时保持空操作；缺少主 PID、权限不足等会明确报错。Windows 活动调用不支持 POSIX 信号，请在启动窗口使用 Ctrl+C。不要把这个维护入口暴露给普通 HTTP 请求。

公共业务函数放在配置加载的 apps/functions.php 等文件；测试和辅助文件放 data/。不要复制框架的 JSON、SQL、校验、HTTP 抓取能力，也不要修改第三方原版源码来适配业务。
