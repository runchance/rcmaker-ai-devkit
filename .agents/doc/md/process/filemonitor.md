# 开发文件监控

文件监控用于开发时发现变化并请求重载，不是无停机发布、备份或生产配置管理。框架已有 FileMonitor，不要另写轮询脚本。

## 配置

合并到已有 config/process.php；通常项目已经有 RC_monitor，不要重复添加：

```php
<?php
return [
    'RC_monitor' => [
        'handler' => \RC\Helper\Process\FileMonitor::class,
        'reloadable' => false,
        'constructor' => [
            'monitor_dir' => [
                BASE_PATH . '/apps',
                BASE_PATH . '/config',
                BASE_PATH . '/support',
                BASE_PATH . '/view',
                phar_path() . '/.env',
            ],
            'monitor_extensions' => ['php', 'html', 'htm'],
            'staticMode' => true,
        ],
    ],
];
```

首次建立快照，不因旧文件时间马上重载；之后每秒比较元数据，支持新增、修改和删除。精确 .env 文件始终监控，其余文件按后缀大小写敏感匹配。不要把数据库、日志、缓存、上传/导出目录放进扫描范围。

## 发现变化后

| 环境 | 行为 |
| --- | --- |
| Linux | 请求当前主进程重载，影响其管理的可重载组，不是按文件所属应用只重启一个组 |
| Windows | 监控进程正常退出，由框架监督器按设计重启开发进程 |
| PHP 语法错误 | 用真实 PHP CLI -l 检查变化文件，坏项不触发重载，不挡住其他有效变化 |
| 单文件 Micro | 不能当 PHP CLI 执行 -l，不靠监控更新归档内源码；重新构建发布 |

reloadable=false 让监控进程保留自身快照。配置缺失目录/后续出现目录、坏文件和其他目录分别处理，不依赖一个全局“最新时间”游标。staticMode=false 只是每轮新建目录迭代器，不是另一个热更新协议。

## 使用边界

监控是元数据轮询，不逐文件读取/哈希内容。两次扫描之间改动又恢复，或所有比较元数据都未变，仍可能漏检；不能当可靠变更日志。PHP -l 只验证单文件语法，不证明依赖、配置或启动一定正确。

新增/删除进程、改端口/进程数量、主进程已加载的类和启动定义通常需要完整停止再启动。开发 reload 不应被描述成“代码修改永远不需要重启”。

默认监控路径遵守 BASE_PATH、view/public 等框架路径及外部 .env。已打包代码在 PHAR 内，不让监控器向二进制旁释放源码或修改客户数据；生产交付通常关闭开发监控。
