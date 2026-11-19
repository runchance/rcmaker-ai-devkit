# SDB

SDB 是 `simple_database` 的简写，`SDB()` 方法也是 `simple_database()` 的请求对象映射写法。

SDB 用于在 `medoo`、`thinkORM`、`laravelORM` 等数据库组件之间提供一层常用查询语法包装，减少简单业务查询在不同底层框架之间的写法差异。

> 运用 `SDB` 可以在常见查询场景下减少不同数据库框架之间的语法差异，但它并不等于完全无差别兼容所有底层能力。

> `SDB()` 方法和 `DB()` 方法类似，也可以通过参数切换数据库框架和数据库类型，例如 `$db = $req->SDB('think','sqlsrv')`。

> `DB()` 属于原生数据库支持层，`SDB()` 属于统一语法包装层。两者不要混用理解。

## 先配置，再查询

新项目默认使用内置 Medoo + SQLite，不需要外部数据库或额外 ORM 包。ThinkORM、Illuminate 为可选 Composer 组件，安装并配置对应 bootstrap 后再使用，参见[支持库](md/db/frame.md)与[连接配置](md/db/config.md)。以下用例假设业务表已建立；业务端不重新初始化连接。

`table()` / `t()` 会重置上一条查询的条件、排序、限制及锁；每条新查询从它开始。不要把同一个可变查询对象当作多个独立查询共享。

| 执行结果 | 如何判断 |
| --- | --- |
| 查询或写入失败 | 严格判断 `=== false`；受控服务端可读取 `error()` |
| 单条未找到 | 通常为 `null`，不是数据库故障 |
| 多条未找到 | `[]`，不是数据库故障 |
| 更新 / 删除成功 | 返回值随引擎不同，不代表实际影响行数；零行也可成功 |

`debug()` 是服务端诊断工具，不改变查询是否执行。下文的 SQL 输出仅供本地调试，生产接口不要返回 `sql()`、`error()` 或原始数据库异常。

## Medoo 新版支持

框架内置 Medoo 2.6.1 稳定版。已有 SDB 查询链和 AutoForm 继续使用框架创建的连接，不需要在业务中调用 `Medoo::start()`。

| 能力 | 用法 |
| --- | --- |
| 类型转换、JSON、字段别名 | Medoo 引擎下，`find()`、`select()`、`paginate()` 可以传入字段数组，如 `['id[Int]', 'profile[JSON]'] |
| 原始条件参数绑定 | `whereRaw('score >= :min', [':min' => 60])`，不同值使用不同占位符名称 |
| PostgreSQL 插入主键 | `add($data, 'id')` 后调用 `id()`；AutoForm 会传入配置的 `index`，避免触发器中的其他序列影响返回值 |
| 空集合条件 | `whereExp('wi', 'id', [])` 不匹配记录；`wni` 对应不排除任何记录 |
| 正则否定条件 | `where('name', 'not regexp', '^test')`，仍需数据库本身支持正则运算 |
| 原生扩展能力 | `native()` / `instance()` 返回当前 SDB 使用的同一个连接，可访问 Medoo 建表、日志等接口 |

```php
$db = $req->SDB();
$rows = $db->table('user')
    ->where('status', 1)
    ->whereRaw('score >= :min', [':min' => 60])
    ->select(['id[Int]', 'name', 'profile[JSON]']);

// PostgreSQL 推荐明确传入主键名。其他引擎的主键能力以其实现为准。
$db->table('user')->add(['name' => 'Alice'], 'id');
$id = $db->id();
```

> **安全边界：** 字段名、排序方向和 SQL 片段只能来自代码或业务白名单，用户输入通过条件值或绑定参数传入。`where('任意 SQL')` 仍用于可信 SQL，不要拼接请求参数。无效条件会报错，不会被悄悄忽略。

> **升级注意：** `[Object]` 隐式 PHP 反序列化已禁用，建议存取 JSON。旧的序列化数据可先作为字符串读取，再由业务明确控制迁移。`native()->log()` 的每项现在是 `[SQL, 执行耗时]`，不再只是 SQL 字符串。

数据库建表仅在迁移、安装等阶段执行。例如 `native()->create('example', ['@id', 'name' => 'VARCHAR(100)'])` 会按数据库生成自增主键。PostgreSQL 要求 10+，Oracle 要求 12c+；这不是让模型重复初始化数据库连接。

复杂的 AND / OR 组合建议用闭包明确分组。分页统计与数据查询会使用相同筛选条件；简单分页只多取一条判断下一页，不执行总数查询。

## 查询构造

### 获取所有行 

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = $req->SDB();
        $user = $db->table('user')->select();
        /*OR
           $user = $db->t('user')->s(); 
        */
        return $req->json($user);
    }
}
?>
```


### 获取一行

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = $req->SDB();
        $user = $db->table('user')->find();
        return $req->json($user);
    }
}
?>
```

### 获取指定的字段

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = $req->SDB();
        $user = $db->table('user')->select('id,name');
        return $req->json($user);
    }
}
?>
```

### debug 开启调试

> 某些情况下需要调试 SQL 语句，可以预先调用 `debug()`。

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->table('user')->select('id,name');
        return $db->sql();
    }
}
?>
```

### error 显示错误

> SQL 执行失败通常返回 `false`，由 `error()` 提供当前错误；条件、配置等参数错误仍可能抛异常。不能用 `if (!$result)` 混淆空结果与故障。

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = $req->SDB();
        $user = $db->table('user_error')->select('id,name');
        if ($user === false) {
            throw new \RuntimeException('用户查询失败');
        }
        return $req->json($user);
    }
}
?>
```

示例故意查询不存在的表，框架进入异常处理。需要诊断时仅在受控服务端记录 `$db->error()`；不要把含表名、SQL 或账号信息的数据库错误原样返回客户端。


### 操作数据的主要方法 
```text
//获取一条数据(常见场景下返回一维数组，未命中时可能返回 null)
find($field='*');
f($field='*');

//获取多条数据(常见场景下返回二维数组)
select($field='*');
s($field='*');

//删除数据
delete();
d();

//添加数据
add(array $data, ?string $primaryKey = null);
a(array $data, ?string $primaryKey = null);

//修改数据
update(array $data);
u(array $data);

//返回带分页的数据列表
paginate($field='*',$listRows = null,$simple = false);
p($field='*',$listRows = null,$simple = false);

//获取数量
count($field='*');
c($field='*');

//聚合
agg($function,$field);

```

### JOIN 语句
> join($joinTable,$joinTableOn,$tableOn,$joinType)  $joinType 默认为 `INNER` 也可以设置为 `LEFT` 或 `RIGHT`

> 简写 j($joinTable,$joinTableOn,$tableOn,$joinType) 

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = $req->SDB();
        $user = $db->table('user')
        ->join('group','group.user_id','user.id')
        ->j('user_extend','user_extend.user_id','user.id')
        ->where('user.id',1)
        ->find();
        return $req->json($user);
    }
}
?>
```

```php
<?php
namespace app\index\controller;

class index{
	public function index($req)
    {
        $db = $req->SDB();
        $user = $db->table('user AS u')
        ->join('group AS g','g.user_id','u.id','LEFT')
        ->join('user_extend AS e','e.user_id','u.id','LEFT')
        ->where('u.id',1)
        ->find();
        return $req->json($user);
    }
}
?>
```

### where

你可以使用多个where进行链式查询

> where($field,$op,$value,$whereType)

> 简写  w($field,$op,$value,$whereType)

其中 $op 为操作方法,缺省为`=`, 不区分大小写 支持`=`、`>`、`<`、`>=`、`<=`、`<>`、`[NOT ]LIKE`、`[NOT ]between`、`[NOT ]in`、`[NOT ]NULL`等

$whereType 模式为 `AND` 如果设置为 `OR`, 则构造器会拼接为 `OR $where`

当前三种 SDB SQL 引擎都支持 `where('id', 'IN', [1,2,3])`；传数组，不需要拼成逗号字符串。`whereExp('wi', 'id', [1,2,3])` 也是常用写法。底层数据库的类型、大小写、正则、函数和锁仍存在差异，不应据此承诺所有 SQL 方言完全一致。

控制器中切换使用 `$req->SDB('think')` 或 `$req->SDB('laravel')`；全局助手则是 `SDB($req, 'think')`，不要漏掉请求对象。原生能力参见 [ThinkORM](https://github.com/top-think/think-orm) 和 [Illuminate 查询](https://laravel.com/docs/13.x/queries)，其原生语法不能直接当作 SDB 语法。

```php
<?php
namespace app\index\controller;

class index{
	public function where($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->table('user')->where('id',1)->where('id','<',1000)->where('id','>',0)->where('name','LIKE','王%','OR')->find();
        var_dump($db->sql());
        return $req->json($user);
    }
    public function wherein($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->t('user')->w('id','IN',[1,2,3,4,5,6])->s();
        var_dump($db->sql());
        return $req->json($user);
    }
}
?>
```

#### whereOr

你可以使用多个whereOr进行链式查询

> whereOr($field,$op,$value)

> 简写  wo($field,$op,$value)

```php
$user = $db->table('user')->whereOr('username','tom')->whereOr('mobile','13888888888')->where('active',1)->find();
```

以上语句等同于下

```php
$user = $db->table('user')->where('username','tom','OR')->where('mobile','13888888888','OR')->where('active',1)->find();
```

值得注意的是: 在`SDB`中多个`whereOr`会自动进行括号归集并自动与其他 `where` 条件进行 `AND` 组合,这也是SDB有别于`ThinkORM`和`LaravelORM`的用法;

以上链式操作对应的SQL语句类似：`SELECT * FROM user WHERE (username = 'tom' OR mobile = '13888888888') AND active = 1 LIMIT 1`

### where 或 whereOr 闭包查询
> 统一包 `runchance/rcmaker-php` 已包含此能力，无需另装旧框架包。

> where(Closure)
> 简写 w(Closure)

> whereOr(Closure)
> 简写 wo(Closure)

有时候查询语句需要比较复杂的`OR`和`AND`嵌套,这时候单纯使用whereOr和where就很难达到目的,此时可以运用where闭包达到目的。

案例1：`SELECT * FROM users WHERE (user_id BETWEEN 1 AND 10 OR user_id BETWEEN 50 AND 70) AND (user_name LIKE 'a%' OR user_name LIKE 'b%') AND active >= 1`

以上案例是较复杂的条件嵌套查询,在SDB中可以这样实现：

```php
        $query = $db->t('users')
        ->w(function($q){
            $q->whereOr('user_id','bt',[1,10])->whereOr('user_id','bt',[50,70]);
        })
        ->w(function($q){
            $q->whereOr('user_name','LIKE','a%')->whereOr('user_name','LIKE','b%');
        })
        ->w('active','>=',1)
        ->s();
```

案例2: `SELECT * FROM users WHERE (user_name = '北乔峰' AND active = 1) OR (user_name = '南慕容' AND active = 1) LIMIT 1`

```php
        $query = $db->t('users')
        ->whereOr(function($q){
            $q->where('user_name','北乔峰')->where('active',1);
        })
        ->wo(function($q){
            $q->where('user_name','南慕容')->where('active',1);
        })
        ->find();
```

注意： `whereOr(Closure)` 会把包内条件合并然后通过`OR`与包外条件进行组合,  `where(Closure)` 会把包内条件合并然后通过`AND`与包外条件进行组合

> 当前三种 SQL 引擎的 SDB `where()` / `whereOr()` 闭包都接收独立的 SDB 分组对象，可继续使用这里的 `w()` / `wo()` 等方法。不要与 `native()` / `instance()` 上原生构造器的闭包混淆。闭包必须添加有效条件；复杂权限条件始终显式分组，避免意外扩大查询范围。


### 高级查询

> whereExp($op,$field,$value,$whereType)

> 简写 we($op,$field,$value,$whereType)

$whereType 模式为 `AND` 如果设置为 `OR`, 则构造器会拼接为 `OR $where`

```php
<?php
namespace app\index\controller;

class index{
	public function where($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->table('user')->whereExp('wb','id',[1,1000])->select();
        var_dump($db->sql());
        return $req->json($user);
    }
    public function where1($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->t('user')->we('wl','name','王%')->we('wni','id',[1,2,3,4,5],'OR')->s();
        var_dump($db->sql());
        return $req->json($user);
    }
    public function where2($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->table('user')->where('id',1)->whereExp('wnn','name','OR')->select();
        var_dump($db->sql());
        return $req->json($user);
    }
}
?>
```

如上面的例子 实际上指向的是 `whereBetween`

使用不同的数据库框架 whereExp 中支持的操作方式不太相同, $op可以是全写也可以为简写 例如 `whereExp('wb','user_id',[1,1000])` 和 `whereExp('whereBetween','user_id',[1,1000])` 是一样的

1、medoo 支持的操作方法

```
'wb'=>'whereBetween',
'wnb'=>'whereNotBetween',
'wi'=>'whereIn',
'wni'=>'whereNotIn',
'wl'=>'whereLike',
'wnl'=>'whereNotLike',
'wn'=>'whereNull',
'wnn'=>'whereNotNull'
```

2、thinkORM 支持的操作方法

```
'or'=>'whereOr',
'wb'=>'whereBetween',
'wnb'=>'whereNotBetween',
'wi'=>'whereIn',
'wni'=>'whereNotIn',
'wl'=>'whereLike',
'wnl'=>'whereNotLike',
'we'=>'whereExists',
'wne'=>'whereNotExists',
'wn'=>'whereNull',
'wnn'=>'whereNotNull',
'wt'=>'whereTime',
'wbt'=>'whereBetweenTime',
'wnbt'=>'whereNotBetweenTime',
'wc'=>'whereColumn'
```

3、laravelORM 支持的操作方法

```
'or'=>'orWhere',
'wb'=>'whereBetween',
'orwb'=>'orWhereBetween',
'wnb'=>'whereNotBetween',
'orwnb'=>'orWhereNotBetween',
'wc'=>'whereColumn',
'orwc'=>'orWhereColumn',
'wt'=>'whereTime',
'orwt'=>'orWhereTime',
'wd'=>'whereDay',
'orwd'=>'orWhereDay',
'wdt'=>'whereDate',
'orwdt'=>'orWhereDate',
'wm'=>'whereMonth',
'orwm'=>'orWhereMonth',
'wy'=>'whereYear',
'orwy'=>'orWhereYear',
'wi'=>'whereIn',
'orwi'=>'orWhereIn', 
'wni'=>'whereNotIn',
'orwni'=>'orWhereNotIn',
'wn'=>'whereNull',
'orwn'=>'orWhereNull',
'wnn'=>'whereNotNull',
'orwnn'=>'orWhereNotNull'
```

> laravelORM 有大量的 or{$op}方法, 其实 `whereExp('wb','user_id',[1,1000],'OR')` 与 `whereExp('orwb','user_id',[1,1000])` 是一样的;


### order 排序语句

> `order($order)`  `$order` 可以为数组或字符串

> 简写 `o($order)`

```php
<?php
namespace app\index\controller;

class index{
	//单字段排序 默认为升序 ASC
	public function order($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->table('user')->where('id','>',0)->order('id')->select();
        var_dump($db->sql());
        return $req->json($user);
    }

    //多字段排序
	public function order1($req)
    {
        $db = $req->SDB()->debug();
        $order = [
          ['id','ASC'],
          ['name','DESC'],
        ];
        $user = $db->table('user')->where('id','>',0)->order($order)->select();
        var_dump($db->sql());
        return $req->json($user);
    }

    //随机排序：由所选引擎生成方言，不需要业务拼接 RAND()/RANDOM()。
	public function order2($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->t('user')->w('id','>',0)->o('rand()')->s();
        var_dump($db->sql());
        return $req->json($user);
    }
}
?>
```

### limit 语句

> `limit($limit=10,$offset=null)`

> 简写 `l($limit=10,$offset=null)`

数量与偏移必须是非负整数或合法整数字符串，`limit(0)` 返回空结果；负数、小数、布尔值等会拒绝。`limit(20, 40)` 表示跳过 40 条后最多读取 20 条。更新、删除的正数 LIMIT/OFFSET 支持仍受数据库方言限制；MongoDB 不因此获得 SQL 的限量写入。

```php
<?php
namespace app\index\controller;

class index{

	//限制1条,偏移为0
	public function limit1($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->table('user')->where('id','>',0)->limit(1)->select();
        var_dump($db->sql());
        return $req->json($user);
    }

    //跳过前2条，再取最多2条；稳定翻页应配合 order('id')
	public function limit2($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->t('user')->w('id','>',0)->o('id')->l(2,2)->s();
        var_dump($db->sql());
        return $req->json($user);
    }

}
?>
```

### having 语句, 对分组的结果集进行筛选

> `having($having)`

> 简写 `h($having)`

这里只演示分组字段的简单比较。Medoo 的复杂 HAVING 要用条件数组或 `Medoo::raw()`；ThinkORM、Illuminate 的可信 SQL 写法仍遵循各引擎接口，不能直接互换。不要拼接客户端参数。

```php
<?php
namespace app\index\controller;

class index{

	public function group1($req)
    {
        $db = $req->SDB()->debug();
        $user = $db->table('user')->where('id','>',0)->group('age')->having('age > 13')->select('age');
        var_dump($db->sql());
        return $req->json($user);
    }

}
?>
```


### count() 方法 获取查询的行数
> `count($field='*')`

> 简写 `c($field='*')`

```php
<?php
namespace app\index\controller;

class index{

	//获取查询的数量
	public function avg($req)
    {
        $db = $req->SDB();
        $count = $db->table('user')->where('age','>',12)->count();
        return $count;
    }

}
?>
```



### 聚合方法

> `agg($function,$field)`

```php
<?php
namespace app\index\controller;

class index{

	//求平均值
	public function avg($req)
    {
        $db = $req->SDB();
        $avg = $db->table('user')->where('age','>',12)->agg('avg','age');
        return $avg;
    }

    //获取最大值
	public function max($req)
    {
        $db = $req->SDB();
        $max = $db->table('user')->where('age','>',12)->agg('max','age');
        return $max ;
    }

    //获取最小值
	public function min($req)
    {
        $db = $req->SDB();
        $min = $db->table('user')->where('age','>',12)->agg('min','age');
        return $min;
    }

    //获取累加值
	public function sum($req)
    {
        $db = $req->SDB();
        $sum = $db->table('user')->where('age','>',12)->agg('sum','age');
        return $sum;
    }

}
?>
```

### 添加数据

```php
<?php
namespace app\index\controller;

class index{

	public function add($req)
    {
        $db = $req->SDB()->debug();
        $adduser = $db->table('user')->add(['name'=>'jack','age'=>12]);
        $id = $db->id();
        var_dump($db->sql());
        return $adduser === false ? 'insert failed' : 'insert ok id is'.$id;
    }

}
?>
```

### 修改数据

```php
<?php
namespace app\index\controller;

class index{

	public function update($req)
    {
        $db = $req->SDB()->debug();
        $updator = $db->table('user')->where('age','>',99)->update(['name'=>'oldman']);
        var_dump($db->sql());
        return $updator === false ? 'update failed' : 'update ok';
    }

}
?>
```

### 删除数据

```php
<?php
namespace app\index\controller;

class index{

	public function del($req)
    {
        $db = $req->SDB()->debug();
        $deletor = $db->table('user')->where('id','in',[100,101,102,103])->delete();
        var_dump($db->sql());
        return $deletor === false ? 'delete failed' : 'delete ok';
    }

}
?>
```

### 分页数据

```php
<?php
namespace app\index\controller;

class test{

    public function paginate($req)
    {
        $db = $req->SDB()->debug();
        $data = $db->table('user')->where('id','>',0)->order('id')->paginate();
        if ($data === false) {
            throw new \RuntimeException('分页查询失败');
        }
        return $req->json(['code' => 0, 'msg' => 'ok', 'data'=>$data,'paginate'=>$data->render()]);
    }

}
?>
```

分页参数设置

`paginate($field='*',$listRows = null,$simple = false);`

`$field` 为查询的字段

`$listRows` 为数字时候表示 查询的条目限制

`$simple` 是否开启简单分页 , 开启后不显示总数,只能进行上一页和下一页操作

```php
$listRows = [
    'query'     => [], //ThinkORM / Illuminate 的链接参数；Medoo 使用 path
    'fragment'  => '', //ThinkORM / Illuminate 的链接锚点
    'var_page'  => 'page', //分页变量
    'list_rows' => 15, //每页数量
    'path' => '/?page=[PAGE]' //Medoo 的分页链接模板
];
```




分页对象支持 `render()`，但三种引擎的 JSON 元数据和可配置链接参数并不完全相同。需要固定 API 格式时，由业务明确选择字段返回；不要直接把请求参数当作分页配置。Medoo 的 `query` / `fragment` 不会自动拼到 `path`，须由可信代码生成并正确编码。

Medoo / Illuminate 返回 `RC\Helper\Paginator`，总数方法是 `getTotalItems()`；ThinkORM 保留原生分页对象，总数方法是 `total()`。不要把某一引擎的专有方法当作 SDB 通用接口。跨引擎业务可优先通过 `toArray()` 读取需要的 `total`、`data` 等字段，再明确组织自己的响应。

### 原生查询

> 有时候复杂的SQL语句需要原生查询,可以调用 `$db->query($sql,$fetch)` 进行,原生查询也支持包裹在事务里,原生查询需要注意避免`SQL注入`问题

1、执行只返回`true`和`false`的sql,比如 `creat table` 、`update table`、 `delete table` 等, `$fetch` 参数缺省或设置为`false`

```php
<?php
namespace app\index\controller;

class index{

    public function update($req)
    {
        $db = $req->SDB();
        $updator = $db->query('UPDATE user SET name=\'Jack\' WHERE id=1');
        return $updator === false ? 'update failed' : 'update ok';
    }

}
?>
```

2、读取结果集时必须显式传入 `true`；`query()` 的 `$fetch` 默认是 `false`，省略不会自动返回 SELECT 的数据行

```php
<?php
namespace app\index\controller;

class index{

    public function getUser($req)
    {
        $db = $req->SDB();
        $users = $db->query('SELECT * FROM user WHERE id>100',true);
        if ($users === false) {
            throw new \RuntimeException('用户查询失败');
        }
        return $req->json($users);
    }

}
?>
```






### 事务以及锁

`startTrans()` / `st()` 开始事务，`commit()` / `cm()` 提交，`rollback()` / `rb()` 回滚。事务及相关操作必须使用同一连接；不要另取一个连接完成其中某一步。常见写入优先使用[自动表单事务](md/module/autoform.md?id=事务)。

`lock(true)` / `lc(true)` 是排他行锁请求，由所选 SQL 引擎生成合适语法，不是统一追加字符串 `LOCK FOR UPDATE`。SQLite 与 MongoDB 不支持此接口，直接要求行锁会报错；需要可切换数据库时先检查 `supportsRowLocks()`，同时理解 SQLite 的事务锁与行锁并不等价。

```php
$db = $req->SDB();
$db->startTrans();
try {
    $query = $db->table('user')->where('id', 1);
    if ($db->supportsRowLocks()) {
        $query->lock(true);
    }
    $user = $query->find();
    if ($user === false) {
        throw new \RuntimeException('用户查询失败');
    }
    if ($user !== null) {
        $written = $db->table('user')->where('id', 1)->update(['name'=>'reviewed']);
        if ($written === false) {
            throw new \RuntimeException('用户更新失败');
        }
    }
} catch (\Throwable $error) {
    try {
        $db->rollback();
    } catch (\Throwable) {
        // 回滚也可能失败，不能覆盖原异常或继续用这次事务写入。
    }
    throw $error;
}
$db->commit(); // 提交失败不自动重做写入或盲目回滚。
return $req->json(['code'=>0, 'msg'=>'ok']);
```

事务无法替代唯一索引、权限检查或幂等设计。提交异常可能是确认丢失，不等于写入未发生；清理失败后连接状态也可能不确定。框架不会在此自动重放 SQL。

仅在复杂 SQL 确有需要时使用底层 `db()`；值必须绑定，不能拼接请求输入。例如下例仅适用于 Medoo，其他引擎使用各自的绑定接口：

```php
$id = validator()->check($req->get('id'), ['rule'=>'pint','name'=>'用户 ID']);
$native = db('medoo');
$statement = $native->query(
    'SELECT id, name FROM products WHERE id = :id',
    [':id'=>$id]
);
$rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
return $req->json($rows);
```

### bind 方法

> 如果使用 `thinkORM` 或者 `laravelORM` 本身框架带了很多实用的链式方法进行查询和操作, 但是SDB不可能一一进行适配, 这时候就可以用 bind 方法调用 源框架的链式方法

比如想用 `laravelORM` 的 `CrossJoin` 你可以这样写：

> 简写 `b($exp, ...$bind)`


```php
<?php
namespace app\index\controller;

class index{

	public function CrossJoin($req)
    {
        $db = $req->SDB('laravel');
        $user = $db->table('user')->bind('crossJoin','colors')->where('age','>',12)->select('user.id,user.name');
        if ($user === false) {
            throw new \RuntimeException('关联查询失败');
        }
        return $req->json($user);
    }

}
?>
```

又或者想用 `thinkORM` 的 `union` 你可以这样写：

> **提示：**
> 框架的默认 ThinkORM SQLite builder 已适配 UNION / UNION ALL，字符串与闭包分支都可以使用。SQL 字符串只来自可信代码，输入值必须绑定；查询失败要处理，不能把 `false` 当成功数据返回。显式配置自己的 builder 时，需自行保留相应适配。

```php
<?php
namespace app\index\controller;
class test{
	public function index($req)
    {
    	$db = $req->SDB('think')->debug();
        $user = $db->t('user')->b('union','SELECT name FROM user_1')->s('name');
        if ($user === false) {
            throw new \RuntimeException('联合查询失败');
        }
        var_dump($db->sql());
        return $req->json($user);
    }
}
?>
```


ThinkORM 也可以用闭包构造 UNION 分支，避免业务拼接输入值：

```php
<?php
namespace app\index\controller;

class test
{
    public function unionList($req)
    {
        $db = $req->SDB('think');
        $rows = $db->table('user')->where('name', 'Jack')
            ->bind('union', static function (\think\db\Query $query) {
                $query->table('user_1')->field('name')->where('name', 'Union');
            })
            ->order('name')->select('name');
        if ($rows === false) {
            throw new \RuntimeException('联合查询失败');
        }
        return $req->json($rows);
    }
}
```

这里的 `$query` 是 **ThinkORM 原生查询对象**，不是前文 `SDB->where(Closure)` 里的 SDB 分组对象。默认 MySQL、PostgreSQL、SQLite 的闭包 UNION、IN、EXISTS 和标量子查询都保留参数绑定，不把 `buildSql()` / `fetchSql()` 的诊断字符串拿来执行。SQLite 还单独处理 UNION 分支自己的排序/限行；外层排序和限行作用于整个结果。上游对混合 `union()` / `unionAll()` 的约定不变：最后一次调用的类型作用于整组分支，不能用它表达逐分支混合运算符。

> **自定义与性能：** 自定义 builder 要继承相应的 `RC\Helper\Db\ThinkOrm\MysqlBuilder`、`PgsqlBuilder` 或 `SqliteBuilder`；明确选择上游原版会绕过适配。普通查询不会新增模式 SQL；MySQL/PostgreSQL 仅在子查询的可信 SQL 本身含反斜线时读取实际执行连接的字符串模式，绑定值中的反斜线不触发。业务输入始终使用条件值或绑定，不用 `PDO::quote()` 拼接。MySQL PDO 在 `NO_BACKSLASH_ESCAPES` 下解析少数含引号、反斜线和伪占位符的原始字面量仍可能报 `HY093`，这是未解决的原生驱动限制，不自动降级为模拟预处理。

### ThinkORM 逐行读取

需要导出等原生游标能力时，先从已有 SDB 实例获取连接。普通业务读写仍使用 SDB 或自动表单，不另行初始化数据库：

```php
<?php
namespace app\index\controller;

class test
{
    public function scanUsers($req)
    {
        $connection = $req->SDB('think')->instance();
        $processed = 0;
        foreach ($connection->table('user')->field('id,name')->order('id')->cursor() as $row) {
            ++$processed;
        }
        return $req->json(['processed' => $processed]);
    }
}
```

游标按单次遍历使用，不调用 `toArray()` 把全部结果重新堆进内存。MySQL 的 `cursor(true)` 为无缓冲模式，同一 PDO 有活动结果时不能执行另一条 SQL；克隆连接对象也不等于新物理连接。需要边读边写时用不同连接 ID，或采用分批处理。

普通循环提前 `break` 会释放临时迭代器；若手工保存了 `$iterator = $collection->getIterator()`，结束后还要 `unset($iterator)`，仅退出循环不够。默认 RC 连接会关闭自己的结果并恢复原缓冲设置；正常耗尽的清理错误会抛出，取消期间的清理失败只记录诊断，不覆盖调用方异常。不要缓存集合对象或跨请求复用，也不要自动重放已读取的数据。

### ThinkORM 查询缓存

缓存默认不开启。需要缓存读取结果时，可使用现有的原生委托：

```php
<?php
namespace app\index\controller;

class test
{
    public function cachedUsers($req)
    {
        $rows = $req->SDB('think')->table('user')->where('name', 'Jack')
            ->bind('cache', true, 60)->select('id,name');
        if ($rows === false) {
            throw new \RuntimeException('缓存查询失败');
        }
        return $req->json($rows);
    }
}
```

默认 MySQL、PostgreSQL、SQLite 的自动键会区分实际 SQL、参数值/类型和结果形状。`cacheAlways()` 用于缓存空结果，`cacheForce()` 用于强制刷新；显式键由开发者保证不会跨租户、权限或结果类型共用。条件闭包在命中缓存时也会编译一次，只构造条件，不执行写库等副作用。流或对象参数跳过自动缓存，查询照常执行；自定义连接应继承对应的 `RC\Helper\Db\ThinkOrm` 连接类。

循环引用、嵌套过深或规模超出检查预算的参数/缺省值也会跳过自动缓存，不改变查询和返回值。普通未缓存查询不增加这项检查；显式键不绕过缓存后端原有的数据校验。

框架原生事务期间，普通及分组读取会绕过自动缓存，不发布未提交数据；显式缓存键由开发者自己负责。原生 MySQL PDO 一条 SQL 的每个命名占位符应独立命名，不要重复同一个 `:id`。

### ThinkORM 分组统计与分页

`group()->count()` 返回分组数，不是原始记录数。默认 MySQL、PostgreSQL、SQLite 会保留条件参数绑定，包含引号的值也直接作为条件传入，不要自行拼接 SQL。

只需要分组数时可调用 `group('status')->count()`。下面沿用本页的 `user` 表，展示按状态分组的完整分页：

```php
<?php
namespace app\index\controller;

class test
{
    public function groupPage($req)
    {
        $page = $req->SDB('think')->table('user')->where('name', 'Jack')
            ->group('status')->order('status')
            ->paginate('status', ['page' => 1, 'list_rows' => 20, 'path' => '/users']);
        if ($page === false) {
            throw new \RuntimeException('分组分页失败');
        }
        return $req->json($page->toArray());
    }
}
```

统计失败返回 `false`，不要当作零条数据。完整分页会先查总分组数；只需要上下页时，给 `paginate()` 传入第三个参数 `true` 使用简单分页。显式主库和事务读取仍使用原连接。

模型的全局/命名 scope 及闭包 scope 也参与分组统计。scope 使用传入的查询参数添加条件，统计与列表应保留相同的租户或业务筛选。

打包后仍使用同一套接口，但目标程序必须包含对应的 PDO 驱动；构建机装有扩展，并不代表 Micro 也有。尤其 `pgsql` 不能代替 `pdo_pgsql`，检查方法见[数据库配置](md/db/config.md)。

原生 Query 的分组缓存保留 `cache()`、`cacheAlways()`、`cacheForce()` 用法；显式键由开发者保证唯一。流或对象参数会绕过自动键缓存，直接执行。自定义 Query 需继承 `RC\Helper\Db\ThinkOrm\Query`，自定义 builder 需继承对应 RC builder；框架不会覆盖显式选择的原版/自定义类。

### 返回框架原生 connect 对象

有时候SDB 不能满足我们对数据的查询或者操作，这个时候可以用 instance() 方法返回原生框架的 connect 对象 继而进行原生框架的语法查询和操作


```php
<?php
namespace app\index\controller;
class test{
	public function index($req)
    {
    	$db = $req->SDB('laravel')->debug();
        $user = $db->table('user')->where('id','>',0)->select();
        $laravelDB = $db->instance();
        $laravelDB->table('user')->updateOrInsert(
	        ['email' => 'john@example.com', 'name' => 'John'],
	        ['votes' => '2']
	    );

        return 'ok';
    }
}
?>
```
