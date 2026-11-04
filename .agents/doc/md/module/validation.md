# 验证器与上传校验

使用 `validator()` 或 `VD()`，由框架提供，不需要业务初始化。自动表单也复用同一验证器，不另外写一套参数过滤。

## 校验一组字段

以下代码放在控制器动作中，`$req` 由框架传入。只返回规则中声明的字段，不把未经验证的整份请求直接传给数据库：

```php
$data = validator()->input($req->post(), [
    'id' => ['rule' => 'pint', 'range' => [1, PHP_INT_MAX]],
    'email' => ['rule' => 'email', 'name' => '邮箱', 'len' => [1, 120], 'options' => ['filter' => 'trim']],
    'name' => ['rule' => 'alnum', 'name' => '昵称', 'len' => [1, 32], 'options' => ['attach' => ['-', '_']]],
]);
return $req->json($data);
```

合法输入例如 `id=42&email=user@example.com&name=tom_42`。整数转为 PHP 整数，过滤后的字符串会作为结果返回。未传必填字段或数据不合法时，默认抛异常，由框架异常处理接管。

## 自行返回校验错误

传入回调后，数据失败返回严格的 `false`，可整理成框架 JSON：

```php
$validator = validator();
$errors = [];
$data = $validator->input($req->post(), [
    'email' => ['rule' => 'email', 'name' => '邮箱'],
    'name' => ['len' => [1, 32], 'name' => '姓名'],
], static function ($field, $failure) use (&$errors): void {
    $errors[$field] = $failure['msg'];
});
if ($data === false) {
    return $req->json(['errors' => $errors])->withStatus(422);
}
return $req->json($data);
```

回调的 `$field` 使用配置的 `name`，未设置时才是字段键；`$failure` 含 `rule/type/exp/msg`。规则拼写、范围或其他配置错误仍抛 `InvalidArgumentException`，不是可当作成功的数据失败。

## 单值、零值与可选字段

```php
$validator = VD();
$quantity = $validator->check($req->post('quantity'), [
    'rule' => 'nnint', 'name' => '数量', 'range' => [0, 100],
], static function ($field, $failure): void {
    // 按需记录本次数据错误；不能在这里把失败值改成已验证数据。
});
if ($quantity === false) {
    return $req->json(['error' => 'invalid_quantity'])->withStatus(422);
}
return $req->json(['quantity' => $quantity]);
```

不要用 `if (!$quantity)` 判断失败，合法的整数 `0` 会被误判。`input()` / `check()` 每次开始新校验，旧失败不会污染下一次。

| 配置 | 含义 |
| --- | --- |
| `rule` | 默认 string；未知规则明确报错 |
| `name` | 失败信息与回调中的显示名 |
| `len` / `length` | 精确长度或 `[最小, 最大]`；`null` 表示不限一端 |
| `range` | 数值精确值或闭区间，例如 `23`、`[1, 100]` |
| `required` | 真正的布尔值，默认 true；`0`、`'0'` 不是空值 |
| `options` | 当前规则的选项，不接受任意函数名作过滤器 |

`required=false` 时，缺失/null 不返回，已提供的空字符串或文件空数组原样返回并跳过该字段校验，业务再决定是否写入。必填字符串只有明确允许 `len=[0, ...]` 才接受空字符串。

## 规则速查

| 规则 | 校验内容 |
| --- | --- |
| `int` / `float` | PHP 范围内整数 / 有限浮点数，结果转换为对应类型 |
| `pint` / `pfloat` | 大于 0 |
| `npint` / `npfloat` | 小于等于 0 |
| `nint` / `nfloat` | 小于 0 |
| `nnint` / `nnfloat` | 大于等于 0 |
| `alpha` / `alnum` | ASCII 字母 / ASCII 字母数字 |
| `chinese` | Unicode Han 汉字，包括扩展字符 |
| `string` | 字符串，不把数组、对象强转成字符串 |
| `email` | 邮箱语法；不证明可投递或归属 |
| `phone` | 中国大陆手机号码语法，不证明号码归属 |
| `ip` / `ipv6` | IPv4 / IPv6 |
| `domain` / `url` / `mac` | 主机名 / URL / MAC 语法，不发网络探测 |
| `date` | 日期；固定格式使用 `options.format` |
| `file` | 文件对象或嵌套文件数组，详见下面 |

文本长度按 UTF-8 字符计算；数值长度按规范化后的值计算，不用于保留前导零。超出 PHP 整数范围的业务编号用字符串及业务约束，不先强转成整数。浮点数不是精确金额类型，不接受 INF/NAN 或溢出。

## 过滤、附加字符与日期

```php
$values = validator()->input($req->post(), [
    'username' => ['rule' => 'alpha', 'len' => [1, 32], 'options' => ['attach' => ['-', '_'], 'filter' => 'trim']],
    'birthday' => ['rule' => 'date', 'options' => ['format' => 'Y-m-d']],
    'note' => ['rule' => 'string', 'required' => false],
]);
return $req->json($values);
```

`attach` 只在匹配时忽略附加字符，**不删除返回值中的字符**；例如 `tom_name` 通过后仍为 `tom_name`。先执行 filter 再匹配。过滤器只支持 `trim`、`htmlspecialchars`、`strip_tags`、`addslashes`，它们不能替代 SQL 参数绑定、HTML 输出编码或权限判断。

固定日期会拒绝无效日历日期，例如 `2026-02-30`。未指定格式仍接受 PHP 可解析的相对日期，生日等输入应明确指定格式。`url` 只校验语法，不是 SSRF 防护，抓取仍须使用框架 `curl()` 并限制可信目的地。

## 校验并保存上传图片

```php
$file = validator()->check($req->file('avatar'), [
    'rule' => 'file', 'name' => '头像',
    'options' => [
        'size' => 2 * 1024 * 1024,
        'ext' => ['png'],
        'mime' => ['image/png'],
        'image' => [null, null, 'png'],
    ],
]);
$directory = phar_path() . '/data/uploads';
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    throw new \RuntimeException('Cannot create upload directory.');
}
$filename = bin2hex(random_bytes(16)) . '.png';
$file->move($directory . '/' . $filename);
return $req->json(['file' => $filename])->withStatus(201);
```

目标由服务端生成，不能拼接客户端原文件名或目录字段。二进制中 `public_path()` 可能在只读 PHAR 内，持久上传使用外部 `phar_path() . '/data'`。示例不自动公开文件；下载、权限和配额由业务控制。

| 文件选项 | 真实检查 |
| --- | --- |
| `size` | 每个文件的字节上限；0 只允许零字节 |
| `ext` | 文件名元数据中的扩展名，不能单独信任 |
| `mime` | Fileinfo 检查实际内容；不信任浏览器声明的 MIME，缺扩展时失败 |
| `image=true` | PHP 能识别的图片元数据，不是完整解码或安全扫描 |
| `image=[宽, 高, 类型]` | 指定项必须匹配，null 表示不限，例如 `[1280, null, 'png']` |

图片类型支持 jpg/jpeg、png、gif、webp、avif、ico、tiff/tif 等 PHP 已知类型，未知名称会报配置错误。图片检查不需要 GD 编码器，但**不能称为绝对安全**；还须限制请求体、采用非执行存储和访问控制，见 [PHP 图片检查说明](https://www.php.net/manual/en/function.getimagesize.php)。

多文件使用字段规则或嵌套数组，返回原有对象/数组结构：

```php
$files = validator()->input($req->file(), [
    'front' => ['rule' => 'file', 'options' => ['size' => 2 * 1024 * 1024, 'ext' => ['png'], 'mime' => ['image/png']]],
    'back' => ['rule' => 'file', 'required' => false, 'options' => ['size' => 2 * 1024 * 1024, 'ext' => ['png'], 'mime' => ['image/png']]],
]);
```

`RC\File` 可检查本地或 PHAR 内文件；`RC\Http\UploadFile` 额外检查上传错误码。`move($完整目标路径)` 成功返回 true，移动后路径、文件元数据和哈希刷新，不使用两个路径参数的第三方签名。

规则缓存只保存小型配置，不保存请求数据或文件对象。框架保留原有 helper/回调入口；升级拒绝错误配置、越界 ID 和无效文件，不为兼容而绕过校验。
