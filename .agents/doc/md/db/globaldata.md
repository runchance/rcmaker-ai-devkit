# GlobalData 共享状态

GlobalData 是一个独立进程内的键值服务，APP 通过 TCP 或 Unix Socket 访问，**不是多个 PHP 进程共用同一份堆内存**。服务重启即丢数据，没有内置 TTL、持久化、认证或 TLS。

普通缓存优先使用框架 `cache()`；需要持久化和更多数据结构时用 Redis。只在确实需要轻量进程间状态时选择 GlobalData。

## 准备独立服务

GlobalData 服务由独立进程维护，不属于 HTTP 应用的请求处理流程。需要使用时，先在部署环境中准备单独的服务入口，按 `RC\Helper\GlobalData\Server` 的参数指定监听地址和端口，并通过专门的进程管理方式启动。

服务入口必须包含其运行环境所需的事件循环启动逻辑，不能只创建 Server 对象就认为服务已运行。默认只监听回环地址，不暴露公网；不要在控制器里创建服务端，也不要把独立服务误当作 HTTP APP 的 `bind_process` 组。

`data/` 默认不进入应用二进制，独立的服务启动脚本需要单独部署。应用可以作为客户端访问已启动的服务；框架不会代替部署者管理这个外部服务的生命周期。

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

Linux 可以配置 Unix Socket，Windows 用 TCP。服务需要可达的受控网络，组件本身不提供复制、故障切换或安全授权。底层使用原版 [GlobalData](https://github.com/walkor/GlobalData)，业务使用 RC 类以保留框架的解码和生命周期保护。
