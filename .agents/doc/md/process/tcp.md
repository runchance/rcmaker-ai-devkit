# TCP 字节流进程

TCP 是字节流，不保留 fwrite/send 的消息边界。这个例子原样回显收到的字节，不把一次 onMessage 当成完整业务请求；需要分包协议时使用已有 Text/Frame 等协议，不自行拼一套不完整解析器。

## 配置

合并到已有 config/process.php：

```php
<?php
return [
    'RC_TCP' => [
        'handler' => \support\process\Tcp::class,
        'listen' => 'tcp://127.0.0.1:8683',
        'count' => 1,
        'reloadable' => true,
    ],
];
```

## 处理类

support/process/Tcp.php：

```php
<?php
namespace support\process;

/** 原始字节流回显，不承担认证或业务消息解析。 */
class Tcp
{
    /** 框架注入；新示例不混用退役中的 Swoole 接收循环。 */
    public function __construct($type, $worker, $timer)
    {
        if ($type === 'swoole') {
            throw new \LogicException('This example requires the default CLI mode.');
        }
    }

    /** 限制发送缓冲；原始 TCP 的消息上限不能靠 maxPackageSize 假定已分包。 */
    public function onConnect($connection): void
    {
        $connection->maxSendBufferSize = 65536;
    }

    /** 片段可以拆分或合并，原样回显才能保持整个字节流一致。 */
    public function onMessage($connection, $data): void
    {
        $connection->send($data);
    }

    /** 示例过载策略是丢弃此连接，不无限积累慢客户端输出。 */
    public function onBufferFull($connection): void
    {
        $connection->destroy();
    }
}
```

## PHP 连接检查

测试文件可以放 data/tests/tcp-client.php，不放根目录或 scripts。下面是独立测试，不是 HTTP 控制器中的阻塞业务代码：

```php
<?php
$client = stream_socket_client('tcp://127.0.0.1:8683', $errno, $error, 2);
if ($client === false) {
    throw new \RuntimeException('TCP connection failed.');
}
stream_set_timeout($client, 2);
try {
    $message = 'hello tcp';
    if (fwrite($client, $message) !== strlen($message)) {
        throw new \RuntimeException('Incomplete test write.');
    }
    $reply = '';
    while (strlen($reply) < strlen($message)) {
        $part = fread($client, strlen($message) - strlen($reply));
        if ($part === false || $part === '') {
            throw new \RuntimeException('Incomplete test response.');
        }
        $reply .= $part;
    }
    echo $reply, PHP_EOL;
} finally {
    fclose($client);
}
```

这个无认证回显示例只监听本机。生产协议还需明确认证、帧大小、读写截止时间、连接数和过载策略。多个 Linux Worker 的连接对象不共享；连接状态放各自 connection->context，不能用一个进程内静态变量代替跨进程存储。
