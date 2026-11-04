# GlobalData 共享状态

GlobalData 是一个独立进程内的键值服务，APP 通过 TCP 或 Unix Socket 访问，**不是多个 PHP 进程共用同一份堆内存**。服务重启即丢数据，没有内置 TTL、持久化、认证或 TLS。

普通缓存优先使用框架 `cache()`；需要持久化和更多数据结构时用 Redis。只在确实需要轻量进程间状态时选择 GlobalData。

## 启动独立服务

下面是源码项目的独立服务入口，保存到 `data/tools/globaldata-server.php`，不在根目录或可能废弃的 scripts 目录新增文件：

```php
<?php
define('ROOT_PATH', dirname(__DIR__, 2));
define('IS_SCRIPT', true);
require ROOT_PATH . '/vendor/autoload.php';

new \RC\Helper\GlobalData\Server(
    rcEnv('globaldata.host', '127.0.0.1'),
    (int) rcEnv('globaldata.port', 2207)
);
\Workerman\Worker::runAll();
```

```shell
php data/tools/globaldata-server.php start
```

Linux 可按 Workerman 方式带 start -d、stop、restart 管理；Windows 用一个服务 Worker 开发。默认只监听回环地址，不暴露公网。这是独立服务，不会随 HTTP APP 的 bind_process 自动启停，也不要把 Server 构造写进每个请求或直接当普通进程 handler 使用。

`data/` 默认不进入应用二进制，此独立脚本不是默认单文件交付内容。已封装 APP 可以作为客户端访问另外部署的服务；需要完整服务托管时沿用项目既定的进程或服务管理方式，不在控制器里再次 runAll。

## APP 读写

服务地址从部署配置读取，各进程指向同一服务才共享状态：

```php
$shared = new \RC\Helper\GlobalData\Client(rcEnv('globaldata.address', '127.0.0.1:2207'));
$shared->timeout = 0.5;
try {
    $created = $shared->add('guide:counter', 0);
    $counter = $shared->increment('guide:counter', 1);
    return $req->json(['created' => $created, 'counter' => $counter]);
} finally {
    $shared->close();
}
```

`add()` 在键不存在时添加，`increment()` 与 `cas()` 是单键原子操作；先读取再写回不是原子操作。不要在每次请求里把共享计数器重设为零。

## 条件更新与数据类型

```php
$shared = new \RC\Helper\GlobalData\Client(rcEnv('globaldata.address', '127.0.0.1:2207'));
try {
    $shared->settings = ['enabled' => false];
    $changed = $shared->cas('settings', ['enabled' => false], ['enabled' => true]);
    $settings = $shared->settings;
    unset($shared->settings);
} finally {
    $shared->close();
}
```

保留上游单键比较语义，只支持标量、null、数组和二进制字符串，不接受对象、枚举、资源或循环引用。缺失键和保存过的 null 都读为 null；add 可覆盖 null，increment 对缺失/null 返回 false。不同项目应在键中使用各自业务前缀，但前缀不是访问授权。

## 容量、节点与连接

| 项目 | 约束 |
| --- | --- |
| 数据 Worker | 每个服务一个；多开 Worker 会变成不同数据集，不是共享容量扩展 |
| 单帧 | 默认 1 MiB，包含头部；两端 max_frame 需一致，允许 64 字节至 64 MiB |
| 结构 | 最多 64 层、100000 节点，含请求包装与键 |
| 超时 | 覆盖连接、写入及读取的总时间，不是单次 read 的无限续期 |
| 多节点 | 默认仍访问首节点；显式 routing=crc32 才分片，改节点顺序/数量会改变键归属 |
| 连接 | 每个客户端独占；close 不关闭其他客户端，不能 clone 或序列化客户端 |

帧限制不是数据集总内存限制。同步调用会占用当前 Worker，服务端宕机或确认丢失会抛异常，不重放旧命令；写入可能已经发生，不要无条件重复执行。

Linux 可以配置 Unix Socket，Windows 用 TCP。服务需要可达的受控网络，组件本身不提供复制、故障切换或安全授权。底层复用原版 [workerman/globaldata](https://github.com/walkor/GlobalData)，业务使用 RC 类以保留框架的解码和生命周期保护。
