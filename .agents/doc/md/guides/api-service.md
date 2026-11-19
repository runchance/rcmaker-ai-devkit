# 实践：写一个商品查询 API

以默认项目为例，创建一个商品查询接口：读取参数、检查输入、查询 SQLite，并返回 JSON。所需能力均由框架提供，无须额外安装路由或 ORM 组件。

## 准备项目

项目需要 PHP 8.5.12+、Composer 2.2+ 和 `pdo_sqlite`。创建方法见 [5 分钟开始](md/quick-start.md)。

默认 `config/bootstrap.php` 已包含 Session、文件缓存和 Medoo，`config/db.php` 默认使用 SQLite。不需要在控制器中重复初始化数据库。

## 建立商品表

以下 SQL 仅用于本地练习，放在项目明确的数据库迁移或安装步骤中执行，**不要放入 HTTP 控制器，也不要每次请求建表**。

```sql
CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    status TEXT NOT NULL
);

INSERT INTO products (name, status)
VALUES ('Notebook', 'published'), ('Draft', 'draft');
```

确认表已建立在 `config/db.php` 指定的 SQLite 数据库中。真实项目按自己的迁移流程管理表结构。

## 编写控制器

新建 `apps/index/controller/products.php`：

```php
<?php
namespace app\index\controller;

class products
{
    public function index($req)
    {
        $input = validator()->input(
            ['status' => $req->get('status', 'published')],
            ['status' => ['rule' => 'alpha', 'len' => [1, 20]]]
        );

        $rows = $req->SDB()
            ->table('products')
            ->where('status', $input['status'])
            ->limit(20)
            ->select(['id', 'name', 'status']);

        if ($rows === false) {
            throw new \RuntimeException('商品查询失败');
        }

        return $req->json(['items' => $rows]);
    }
}
```

这里让 Validator 先处理外部输入，SDB 只接收经过验证的值；字段名和表名来自业务代码，不能由用户请求拼接。数据库异常由框架异常链处理，不把 SQL 和连接信息返回客户端。

## 启动和测试

```shell
php index.php start
```

访问 `http://127.0.0.1:8680/products?status=published`，应返回包含 `Notebook` 的 `items` 数组。`/products` 会调用默认应用的 `products::index()`；若配置了自定义域名或路由，需要以实际 `config/app.php` 为准。

将 `status` 改为 `draft`，应只显示草稿记录。传入无效的 `status` 值会触发校验失败。修改 PHP 源码后按当前运行模式重启对应服务再验证。

## 添加鉴权和分页

- **受保护接口：** 配置 [Token guard](md/module/token.md)，将鉴权放在 [应用或路径中间件](md/middleware.md)，不能只保护一个路由而留下自动控制器入口。
- **标准列表和增删改：** 优先参考 [AutoForm](md/module/autoform.md)；需要自定义查询再使用 [SDB](md/db/sdb.md)。
- **独立服务：** 只有确实需要独立端口或进程资源时，再按 [APP 进程组](md/app-process.md) 拆分。

生产应用还需要身份与资源归属校验、排序白名单、数据库索引、分页上限和针对实际数据库驱动的测试。这些是业务责任，不会因使用框架组件自动完成。
