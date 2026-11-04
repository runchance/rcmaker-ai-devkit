# 拼音转换

使用 `pinyin()` 或 `PY()`，无需另装组件，需要 PHP `mbstring`。旧字符串方法继续保留；词组、姓氏和多音字使用完整转换器，底层词库来自原版 `overtrue/pinyin`。

## 基本用法

下面是控制器动作内的代码，`$req` 由框架传入：

```php
$py = pinyin();
return $req->json([
    'plain' => $py->TransformWithoutTone('我爱中国'),
    'tone' => $py->TransformWithTone('我爱中国'),
    'initials' => $py->TransformUcwords('我爱中国', '-'),
]);
```

结果分别是 `woaizhongguo`、`wǒ ài zhōng guó `（末尾有空格）和 `W-A-Z-G`。

## 原有字符串方法

| 方法 | 默认分隔符 | 非汉字默认处理 |
| --- | --- | --- |
| `TransformWithoutTone($text, $delimiter = '', $outside_ignore = true)` | 空字符串 | 忽略 |
| `TransformWithTone($text, $delimiter = ' ', $outside_ignore = false)` | 空格 | 保留 |
| `TransformUcwords($text, $delimiter = '')` | 空字符串 | 忽略，返回大写首字母 |

前两种方法在**每个已转换的汉字后面**追加分隔符，包括最后一个字；不会自动去掉尾部分隔符。用引号显示边界更容易看清：

```php
$py = PY();
$values = [
    'ignored' => $py->TransformWithoutTone('我爱RCmaker', '-'),
    'preserved' => $py->TransformWithoutTone('我爱RCmaker', '-', false),
    'tone' => $py->TransformWithTone('我爱RCmaker', ' ', false),
    'initials' => $py->TransformUcwords('我爱中国', '0'),
];
// ignored: "wo-ai-"
// preserved: "wo-ai-RCmaker"
// tone: "wǒ ài RCmaker"
// initials: "W0A0Z0G"
```

旧方法采用单字首选读音，不自动判断上下文，例如“重庆银行”仍是 `zhongqingyinxing`。升级词库后，个别字的首选读音可能变化；已有搜索键、姓名或文件名不要未经核对就批量覆盖。

## 词组、姓氏与声调选项

```php
$py = pinyin();
$values = [
    'phrase' => $py->converter()->convert('重庆银行')->join(),
    'surname' => $py->converter()->surname()->noTone()->convert('单田芳')->join(),
    'number' => $py->converter()->useNumberTone()->convert('你好2026')->join(),
];
// phrase: "chóng qìng yín háng"
// surname: "shan tian fang"
// number: "ni3 hao3 2026"
```

常用选项还有 `heteronym()`、`noWords()`、`onlyHans()`、`noTone()`、`yuToV()`、`yuToU()`。先设置选项，再 `convert()`，最后用结果集合的 `join()`、`toArray()` 或 `toJson()`。

每次 `converter()` 返回新实例，选项不会影响下一次调用；不要跨请求保存并反复修改同一个转换器。词组结果不是语义级消歧保证，也不适合原样保留段落空白。

## 编码与打包

```php
$gbk = mb_convert_encoding('我爱中国', 'GBK', 'UTF-8');
$text = pinyin('GBK')->TransformWithoutTone($gbk); // woaizhongguo
```

- 构造参数是旧方法的输入编码，默认 UTF-8，输出始终为 UTF-8；坏字节、错误编码或非字符串文本会明确报错。
- 完整转换器接收 UTF-8，并要求 `mb_internal_encoding()` 为 UTF-8，不会替应用修改全局编码。
- 词库是可复用的进程缓存；不要每个请求调用 `clearCache()`。大批处理完成后可按需释放。
- 使用框架入口时，RC 会适配 PHAR 里的词库路径；项目根目录 `data/` 的默认打包排除不会排除组件内部词库。

拼音不是 HTML、SQL、URL 或文件名的安全过滤器。底层更多选项见 [overtrue/pinyin 官方说明](https://github.com/overtrue/pinyin)，PHAR 内优先从 RC 的 `converter()` 进入，不跳过框架引导。
