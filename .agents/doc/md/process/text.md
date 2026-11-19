# Text 消息进程

Text 以换行分帧：一次回调是一行协议数据，send() 由原生协议补换行。业务消息采用 JSON，可先用固定操作白名单；**不允许客户端指定 PHP 类、方法或文件路径执行。**

## 配置

合并到已有 config/process.php：

```php
<?php
return [
    'RC_TEXT' => [
        'handler' => \support\process\Text::class,
        'listen' => 'text://127.0.0.1:8684',
        'count' => 1,
        'reloadable' => true,
    ],
];
```

## 固定操作与框架验证器

support/process/Text.php：

```php
<?php
namespace support\process;

/** 本机 JSON 行协议，只暴露 ping/hello，不做任意 PHP 远程调用。 */
class Text
{
    /** 运行依赖由框架注入；不在构造或消息中重复初始化组件。 */
    public function __construct($type, $worker, $timer)
    {
        if ($type === 'swoole') {
            throw new \LogicException('This example requires the default CLI mode.');
        }
    }

    /** 每条消息及待发缓冲均有界。 */
    public function onConnect($connection): void
    {
        $connection->maxPackageSize = 16384;
        $connection->maxSendBufferSize = 65536;
    }

    /** 解析 JSON 后由框架验证字段，操作名称只进入服务端固定分支。 */
    public function onMessage($connection, $data): void
    {
        try {
            $input = json_decode($data, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->reply($connection, ['error' => 'invalid_json']);
            return;
        }
        if (!is_array($input) || array_is_list($input)) {
            $this->reply($connection, ['error' => 'invalid_request']);
            return;
        }
        $values = validator()->input($input, [
            'op' => ['rule' => 'alpha', 'len' => [1, 16]],
            'name' => ['rule' => 'string', 'required' => false, 'len' => [1, 32], 'options' => ['filter' => 'trim']],
        ], static function ($field, $failure): void {
            // 数据错误统一回复，不暴露内部校验或业务异常。
        });
        if ($values === false) {
            $this->reply($connection, ['error' => 'invalid_request']);
            return;
        }
        $name = $values['name'] ?? '';
        $result = match ($values['op']) {
            'ping' => ['message' => 'pong'],
            'hello' => ['message' => 'hello ' . ($name === '' ? 'world' : $name)],
            default => ['error' => 'unknown_operation'],
        };
        $this->reply($connection, $result);
    }

    /** JSON 只是 Text 消息编码，不创建 HTTP Response 或手工拼换行帧。 */
    private function reply($connection, array $data): void
    {
        $connection->send(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** 过载关闭此连接，不继续缓存无界输出。 */
    public function onBufferFull($connection): void
    {
        $connection->destroy();
    }
}
```

这里的 JSON 序列化是非 HTTP 的消息编码，HTTP 接口仍使用框架 $req->json()。ping/hello 只是协议演示；需要调用应用业务时，在服务端把操作映射到已审核的应用模型方法，再按需配置所属进程 bootstrap，不让客户端选择任意类/方法，也不把可变用户数据保存在复用对象中。

## PHP 连接检查

例如 data/tests/text-client.php：

```php
<?php
$client = stream_socket_client('tcp://127.0.0.1:8684', $errno, $error, 2);
if ($client === false) {
    throw new \RuntimeException('Text connection failed.');
}
stream_set_timeout($client, 2);
try {
    $message = json_encode(['op' => 'hello', 'name' => 'Tom'], JSON_THROW_ON_ERROR) . "\n";
    if (fwrite($client, $message) !== strlen($message)) {
        throw new \RuntimeException('Incomplete test write.');
    }
    $line = fgets($client, 16384);
    if ($line === false || !str_ends_with($line, "\n")) {
        throw new \RuntimeException('Incomplete test response.');
    }
    $reply = json_decode($line, true, 16, JSON_THROW_ON_ERROR);
    echo $reply['message'], PHP_EOL;
} finally {
    fclose($client);
}
```

示例输出 hello Tom。TCP 读写可能分段，不能把一次 fread 当成完整 JSON。不要把这个阻塞测试客户端复制到每个 APP 请求中；耗时外部调用使用独立进程/框架队列，HTTP 抓取使用框架 curl()。

回环地址不等于完整安全机制。跨主机部署必须另外配置认证、可信网络/TLS、容量、超时和重放策略；这不是带鉴权、重试、发现和追踪的完整 RPC 平台。
