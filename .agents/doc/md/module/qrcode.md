# 二维码生成组件

rcmaker 内置了二维码组件，常用入口有：

- `$req->qrcode()`
- `$req->Q()`
- `qrcode($request, ...)`

当前编码引擎是内置原版 tc-lib-barcode 2.17.3，不再运行旧 phpqrcode。无需另装 Composer 包，生成 PNG 需 PHP 的 GD 扩展。

## 基本用法

```php
<?php
namespace app\index\controller;

class test
{
    public function qrcode($req)
    {
        return $req->Q('Hello RCmaker', 'png');
    }
}
```

访问 `http://localhost:8680/test/qrcode` 会直接显示二维码图片。

也支持 SVG：`return $req->Q('Hello RCmaker', 'svg');`。

## 函数签名

```text
$req->Q($text, $format = 'png', $outfile = false, $level = 0, $size = 3, $margin = 4, $saveandprint = false, array $options = [])
```

参数说明：

参数 | 说明
---|---
$text | 二维码文本内容
$format | `png`、`svg` 返回图片响应；`text` 返回 JSON；`raw` 返回数组
$outfile | 保存文件路径；为 `false` 时不落地文件
$level | 容错级别 `L/M/Q/H`，也接受 `0/1/2/3`
$size | 正整数模块像素尺寸，输出最长边不超过 1024
$margin | 非负整数，按模块数计算的白色静区
$saveandprint | 仅在配合 `$outfile` 时有意义，控制保存后是否同时输出
$options | `quality`（默认 `fast`，可选 `best`）、`version`、`mode`、`case_sensitive`

## 输出格式

### png

```php
return $req->Q('https://example.com', 'png');
```

行为：

- 返回一个 `image/png` 响应
- 如果传了 `$outfile`，可以同时把图片保存到文件

### text

```php
return $req->Q('Hello RCmaker', 'text');
```

行为：

- 返回 JSON 响应
- 内容是二维码的文本编码结果

### raw

```php
$raw = $req->Q('Hello RCmaker', 'raw');
```

行为：

- 直接返回原始二维码数据
- 不会自动包装成响应对象
- 每行是由字节 `0/1` 组成的二进制字符串，不再包含旧 phpqrcode 私有标志；`raw` 保留忽略 `$outfile` 的旧行为。

## 保存文件

保存并显示图片：

```php
return $req->Q('Hello RCmaker', 'png', runtime_path() . '/qrcode.png', 0, 3, 4, true);
```

只保存时，直接使用框架组件，随后按业务需要返回 JSON：

```php
\RC\Helper\QRcode::png('Hello RCmaker', runtime_path() . '/qrcode.png');
return $req->json(['saved' => true]);
```

完整评估掩码：

```php
return $req->Q('Hello RCmaker', 'png', false, 'M', 4, 4, false, ['quality' => 'best']);
```

传入 `$outfile` 且 `$saveandprint=false` 时，图片响应体为空，不要用它期待“保存后自动显示”。父目录必须已经存在且可写，目标路径不能直接来自用户输入。默认 `public_path()` 在独立程序中可能指向只读 PHAR；可重新生成的图片用 `runtime_path()`，需长期保存的文件使用 `phar_path() . '/data/'` 下已创建的目录。

## 备注

- `text` 和 `raw` 更适合调试、二次处理或自己接管输出逻辑。
- 常规 Web 场景下通常直接使用 `png`。
- `fast` 为速度只抽样两个掩码；`best` 评估全部八个。随机掩码不同不等于内容错误，不能用两次 `fast` 的 PNG 字节是否相同判断正确性。
- 空内容、非法参数或固定版本容量不足会抛出异常，不会静默改用另一套编码器。

## 旧版调用兼容

旧 `QRcode` 的 encodeString、encodeString8bit、encodeInput、encodeMask，以及 `QRencode::factory()` 的 encode / encodeRAW / encodePNG 继续可用，不需要恢复旧编码库。

```php
$encoder = \RC\Helper\QRencode::factory('M', 4, 4);
$encoder->eightbit = true; // 强制字节段，不是自动混合分段
$encoder->version = 2;    // 旧接口表示最低版本，容量不足会继续增大
$rows = $encoder->encode('1234567890');
$encoder->encodePNG('1234567890', runtime_path() . '/legacy-qr.png');
```

普通 QRinput 可通过 append / appendEntry 显式添加数字、字母数字、字节或 Kanji 段，再交给 encodeInput / encodeMask；成功后的 `version / width / data` 可继续读取。data 只保留黑白字节 0/1，不保留旧矩阵私有标志。新接口 `options['version']` 仍是固定版本，容量不足报错，两者不能混淆。

已有矩阵转图片的旧入口也可沿用：

```php
$rows = \RC\Helper\QRtools::binarize(\RC\Helper\QRcode::raw('Hello RCmaker'));
\RC\Helper\QRimage::png($rows, runtime_path() . '/matrix.png');
\RC\Helper\QRimage::jpg($rows, runtime_path() . '/matrix.jpg');
$array = \RC\Helper\QRtools::tcpdfBarcodeArray('Hello RCmaker', 'QR,H');
```

图片入口接收等宽 `01` 字符串行，任一输出边不超过1024像素，JPEG需实际运行时支持。文件名省略则输出字节；传文件名则静默保存，PNG可用 `saveandprint: true` 同时输出。可写流由调用方关闭。数组入口保留 `num_rows/num_cols/bcode` 结构，仍复用原版编码器；Web接口通常继续用 `$req->Q()`，不必自行输出图片。

这不包含 QRspec、位流/纠错内部对象、QRinput 位流计算、自定义 bstream 和结构化追加，也不代表其他QRtools缓存/调试方法全部恢复。详细用法见源码包中的 `vendor/runchance/rcmaker-framework/src/Helper/Qrcode/README.md`；原生 API 参考 [tc-lib-barcode](https://github.com/tecnickcom/tc-lib-barcode)。
 

