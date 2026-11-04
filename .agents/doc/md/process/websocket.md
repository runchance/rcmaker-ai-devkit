# WebSocket 进程

Workerman 负责握手、帧解析和默认控制帧行为。新示例不复制 WebSocket 握手算法，也不混入 Swoole Frame/recv 循环。

## 配置

合并到已有 config/process.php：

```php
<?php
return [
    'RC_WEBSOCKET' => [
        'handler' => \support\process\Websocket::class,
        'listen' => 'websocket://127.0.0.1:8682',
        'count' => 1,
        'reloadable' => true,
    ],
];
```

## 处理类

support/process/Websocket.php：

```php
<?php
namespace support\process;

/** 本机文本消息演示；不是已认证的业务 APP 端点。 */
class Websocket
{
    /** 框架注入 Worker/Timer，具体协议仍由原生 Workerman 处理。 */
    public function __construct($type, $worker, $timer)
    {
        if ($type !== 'workerman') {
            throw new \LogicException('This example requires Workerman.');
        }
    }

    /** 限制入站消息及待发缓冲。 */
    public function onConnect($connection): void
    {
        $connection->maxPackageSize = 65536;
        $connection->maxSendBufferSize = 65536;
    }

    /** 握手后调用；第二参数是 Workerman 5 原生 HTTP Request。 */
    public function onWebSocketConnected($connection, $request): void
    {
        $connection->send('connected');
    }

    /** 回调数据是已解码的文本字符串，不是 Swoole Frame。 */
    public function onMessage($connection, $data): void
    {
        $connection->send('hello ' . $data);
    }

    /** 过载关闭此连接，避免慢客户端持续堆积。 */
    public function onBufferFull($connection): void
    {
        $connection->destroy();
    }
}
```

框架现已补齐 onWebSocketConnected 绑定，不需要业务再自己给 Worker 赋同名回调。

## 浏览器连接

本机开发可在可用页面的开发者控制台执行；HTTPS 页面通常不能直接连接明文 ws，部署时使用真实证书的 wss：

```javascript
const socket = new WebSocket('ws://127.0.0.1:8682');
socket.addEventListener('open', () => socket.send('world'));
socket.addEventListener('message', event => console.log(event.data));
```

应依次收到 connected、hello world。二进制消息需选择合适的原生 WebSocket 帧类型，不把任意二进制字节当成已验证 UTF-8 文本。

## 原生事件与安全边界

| 事件 | 含义 |
| --- | --- |
| onConnect | TCP 建连，不表示 WebSocket 握手/业务认证完成 |
| onWebSocketConnect | 握手阶段，参数为 Connection 与原生 HTTP Request |
| onWebSocketConnected | 原生握手处理后的通知，不自动等于应用授权 |
| onWebSocketClose | 收到 Close 控制帧 |
| onWebSocketPing / onWebSocketPong | 收到对应控制帧与数据 |
| onClose | TCP 连接关闭，与 Close 控制帧事件不同 |

框架补齐 Close/Ping/Pong 与 Worker 重载绑定。没有实现自定义控制帧回调时沿用 Workerman 默认行为；一旦自定义 Ping/Close 回调，处理器要按原生契约负责 Pong/关闭，不能只记录日志就假定默认回复仍会执行。

这是独立原生进程，不自动运行 APP 路由、中间件和 Session。对外服务须在握手/消息处理阶段明确认证、Origin 规则、资源权限、消息长度、连接超时及心跳策略；Origin 本身不是身份验证，也不要把 Token 放进会被记录的 URL。认证不能仅靠 TCP onConnect 或“收到握手后通知”。

不同 Linux Worker 不共享 connection 对象或在线用户数组，跨进程消息分发需要已有共享组件或明确的进程通信设计；不能只把一个静态数组叫成集群在线用户表。TLS 配置与统一启动入口见[自定义进程](md/process.md)。
