# 分页

通常直接使用 `SDB($req)->paginate()`。Medoo、Illuminate 和 MongoDB 适配返回 `RC\Helper\Paginator`；ThinkORM 保留自己的分页对象。业务不需要初始化或替换分页引擎。

## SDB 分页

以下代码放在控制器动作中，假定 `users(user_id, user_name)` 已存在。参数校验使用框架验证器，查询失败与没有记录分开处理。

```php
$pageNumber = validator()->check($req->get('page', 1), [
    'rule' => 'pint', 'range' => [1, 100000],
]);
$page = SDB($req)->table('users')->order('user_id')->paginate('user_id,user_name', [
    'page' => $pageNumber,
    'list_rows' => 15,
    'path' => '/users?page=[PAGE]',
]);
if ($page === false) {
    throw new \RuntimeException('User pagination failed.');
}
return $req->json($page->toArray());
```

业务仍需添加权限、所属关系等条件。下面的手动例子不查询数据库，适合已有本页数据的情况。

## 手动分页与 JSON

`$rows` 是调用方已经取得的本页记录，总数与当前页必须匹配实际查询：

```php
$page = new \RC\Helper\Paginator(42, 20, 2, '/articles?page=[PAGE]', $rows);
return $req->json($page->toArray());
```

返回六个字段：`total`、`per_page`、`current_page`、`last_page`、`has_more`、`data`。`items()` 返回原数据；分页对象也实现了 `JsonSerializable`。数据没有经过 HTML 转义，不要直接插入页面。

## 页面导航

```php
$page = new \RC\Helper\Paginator(42, 20, 2, '/articles?page=[PAGE]', $rows);
$page->setPreviousText('上一页')->setNextText('下一页');
$html = $page->render();
```

在模板中输出 `$html`，或直接输出 `$page`，得到相同的导航 HTML。组件生成 Bootstrap 风格的 `pagination` 类名，不自动加载前端样式；按项目已有样式接入即可。

| 常用方法 | 返回内容 |
| --- | --- |
| `render()` / `toHtml()` / 字符串转换 | 同一套已转义的导航 HTML |
| `getPages()` | `num`、`url`、`isCurrent` 组成的页码数组，自行渲染时仍需转义 |
| `getPrevUrl()` / `getNextUrl()` | 上一页 / 下一页 URL，不存在时为 `null` |
| `items()` / `toArray()` | 当前页原数据 / 分页元数据 |
| `hasMorePages()` | 是否有可表示的下一页 |

URL 中使用 RC 的 `[PAGE]`，不是上游的 `(:num)`；不放占位符也能创建对象，但链接不会随页码变化。导航文字只接受普通字符串，不能靠它注入 HTML。

## 简单分页，不查询总数

SDB 的第三个参数设为 `true`：

```php
$page = SDB($req)->table('users')->order('user_id')->paginate('user_id,user_name', [
    'page' => 1, 'list_rows' => 15, 'path' => '/users?page=[PAGE]',
], true);
if ($page === false) {
    throw new \RuntimeException('User pagination failed.');
}
return $req->json($page->toArray());
```

SDB 多取一条记录判断下一页，再去掉这条探测记录，不是简单地把“恰好满页”当成还有下一页。此时 `total`、`last_page` 为 `null`，不生成完整页码，但仍有上一页/下一页。

手动构造时可明确传入真实判断，第六个参数 `false` 表示已到末页：

```php
$page = new \RC\Helper\Paginator(null, 20, 1, '/articles?page=[PAGE]', $rows, false);
return $req->json($page->toArray());
```

省略第六个参数才沿用旧版“本页行数不少于每页容量”的推断。简单分页数据须为数组、`Countable` 对象或 `null`，不会消费 Generator。

## 参数与链接边界

- 总数为非负整数，每页数量为正整数；接受普通十进制数字字符串，拒绝浮点、布尔值、溢出或夹杂其他字符的输入。
- 手动构造时，小于 1 的当前页归一为 1，但超过末页不会自动回退。页码窗口默认 10，`setMaxPagesToShow()` 接受 3–1000。
- 导航允许相对 URL 和 HTTP(S)，拒绝控制字符、反斜杠及 `javascript:` 等协议。相对 URL 或 `//host/path` 仍可能指向站外，不代替业务的跳转白名单。

页码窗口算法复用原版 [jasongrimes/paginator](https://github.com/jasongrimes/php-paginator)；RC 单独处理简单分页、数据/JSON、输入限制和 HTML 转义，不修改上游源码。
