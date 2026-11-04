# PDF 组件

rcmaker 内置 PDF 组件，当前使用原版 TCPDF 7.0.21、tc-lib-pdf 8.83.0 和字体库 4.8.0，不需要另外安装 PDF Composer 包。常用入口有：

- `$req->pdf()`
- `$req->P()`
- `pdf($request, $config)`

每次调用创建独立文档，HTTP 输出通过框架响应返回，不直接 `echo` 或调用原生 `header()`。文本使用 UTF-8。

保留旧公开参数名，也可以使用 PHP 命名参数，例如 `$pdf->Cell(w: 80, h: 10, txt: 'Report')`、`$pdf->Output(name: 'report.pdf', dest: 'I')`。兼容由 RC 适配层完成，第三方源码保持原样；直接 `new TCPDF()` 不经过这层适配。

> [!IMPORTANT]
> TCPDF 7 是新的兼容门面，不是原来的 6.x 引擎。旧内部类不能直接沿用；`ImageEps()` 的旧向量子集和 `setCompression(false)` 由 RC 适配层接管。自定义字体和复杂报表升级前应单独验证，不要同时加载另一份旧 TCPDF。

旧静态字体可以继续使用 `$pdf->AddFont('invoicefont', '', public_path() . '/fonts/invoicefont.php')`，同目录的 `.z` / `.ctg.z` 必须保留。RC 只解析数据，不执行字体 PHP；函数、循环、include 等动态写法会拒绝。新字体建议导入原生 JSON 格式。

需要按名称查找时，在启动代码、首次使用 PDF 前将 `K_PATH_FONTS` 定义为可信目录，例如 `public_path() . '/fonts/'`，再调用 `$pdf->AddFont('invoicefont')`。支持目录本身和一级子目录，PHAR 中相同；JSON 优先，损坏的 JSON 不会悄悄回退到 PHP。未配置自定义目录时，仍可用显式路径。Composer 库与自定义目录组合也能使用 RC 内置字体。

> [!IMPORTANT]
> 使用框架交互工具构建加密程序或独立加密时，可识别的旧静态字体会自动生成 `.php.rcfont.json` 配套数据，字体 PHP 仍被加密。元数据、字体 PHP、`.z` / `.ctg.z` 必须一起发布，默认打包会保留它们；不要手动排除。元数据缺失或与保护文件不匹配会报错，SHA-256 绑定不是数字签名。旧版已加密且没有配套数据的字体，需从原始明文重建。这里只支持静态生成格式，不是任意 PHP 字体脚本兼容。

静态定义总大小限制为 8 MiB。较长的头部注释、空白，或快速检查时被截断的变量名不会导致漏打配套数据；普通业务类仍走快速跳过，不因此逐个完整解析。

## 普通文本测量

`getNumLines()` 估算行数，`getStringHeight()` 估算高度，单位与文档一致；RC 复用原生字体和断行逻辑，不用整段宽度相除来猜行数。

```php
$pdf = $req->pdf();
$pdf->setFont('helvetica', '', 10);
$pdf->AddPage();
$text = 'Invoice items and delivery notes';
$height = $pdf->getStringHeight(w: 70, txt: $text);
$pdf->MultiCell(70, $height, $text);
return $pdf->Output('invoice.pdf', 'I');
```

支持临时 `cellpadding` 数组和 `border` 参数，测量后不会改变后续单元格的内边距、光标或上一行高度。`null` 为零行，空串为一行；`w <= 0` 使用当前方向下的剩余宽度。非空文字扣除内边距后没有可用宽度，或传入 `INF` / `NAN`，会抛出 `InvalidArgumentException`。

这里适用于普通文本；HTML、分栏、禁写区和跨页排版应通过排版事务观察实际位置后回滚。

`MultiCell()` 的普通文本返回值是实际排版的逻辑行数，跨页累计。粗边框、内边距和最小高度留下的空白不会增加返回行数；`ishtml: true` 仍按旧接口返回 `1`。这是 RC 适配，绘制与光标不变，直接 `new TCPDF()` 不经过该修复。

## HTML 目录

旧 `addHTMLTOC()` 可继续使用分级模板，目录插入后会更新目标页码、链接和书签：

```php
$pdf = $req->pdf();
$pdf->setFont('stsongstdlight', '', 12);
$pdf->AddPage();
$pdf->Bookmark('订单总览', 0, 0);
$pdf->Write(8, '订单正文');
$pdf->addTOCPage();
$pdf->addHTMLTOC(page: 1, toc_name: '目录', templates: [
    0 => '<table><tr><td width="80%">#TOC_DESCRIPTION#</td>'
        . '<td width="20%" align="right">#TOC_PAGE_NUMBER#</td></tr></table>',
]);
$pdf->endTOCPage();
return $pdf->Output('orders.pdf', 'I');
```

模板按书签层级从 `0` 索引，每个使用的层级都需配置。`page: 1` 插入到第一页，省略则保留当前位置；空模板数组沿用普通目录。标题作为纯文本转义，模板仅接受可信服务端 HTML。连续行内模板可以合并排版，覆盖 `writeHTML()` 时不要依赖一条目录一次调用。

常用 RTL 表格和换行链接已适配，不代表所有复杂 CSS/RTL 与旧引擎逐像素相同。渲染异常后不可继续发布残缺 PDF；可丢弃文档，或在调用前开启排版事务，失败时 `rollbackTransaction(true)` 后重试。兼容处理都在 RC 层，第三方源码不改。

## HTML 中调用绘图方法

默认关闭，普通报表不需要开启。开发者确有需要时，在**首次使用 PDF 前的启动代码中**定义，只允许必要的方法：

```php
define('K_TCPDF_CALLS_IN_HTML', true);
define('K_ALLOWED_TCPDF_TAGS', '|write1DBarcode|');
```

```php
$pdf = $req->pdf();
$pdf->AddPage();
$params = $pdf->serializeTCPDFtagParameters(['ORDER-001', 'C128']);
$pdf->writeHTML('<tcpdf method="write1DBarcode" params="' . $params . '"/>');
return $pdf->Output('order.pdf', 'I');
```

只接受服务端可信 HTML，不让用户提供标签、方法名或参数；白名单和签名不是 HTML 清洗器。旧参数带当前文档签名，不可跨文档复用；新版 `serializeTCPDFtag()` URI 也兼容，但它没有签名。关闭时标签不能执行方法或换页，开启后仅调用白名单中的公开非魔术方法。常量不能在请求间切换。

回调适合绘图，不应写库、请求网络或关闭文档。表格、样式、换页仍交给原生排版；重复表头可能每页调用一次。第三方源码不变，兼容由 RC 层完成，复杂报表升级前仍需验证。

## 初始化参数

默认初始化参数如下：

```php
[
    'orientation' => 'P',
    'unit' => 'mm',
    'format' => 'A4',
    'unicode' => true,
    'encoding' => 'UTF-8',
    'diskcache' => false,
]
```

例如：

```php
$pdf = $req->P([
    'orientation' => 'P',
    'unit' => 'mm',
    'format' => 'A4',
    'unicode' => true,
    'encoding' => 'UTF-8',
    'diskcache' => false,
]);
```

## 基本用法

```php
<?php
namespace app\index\controller;

class test
{
    /** 通过框架生成中文 PDF，并在浏览器中打开。 */
    public function pdf($req)
    {
        $pdf = $req->P();

        $pdf->SetCreator('rcmaker');
        $pdf->SetTitle('示例报表');

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);

        $pdf->SetFont('stsongstdlight', '', 12);
        $pdf->AddPage();

        $pdf->Write(8, '你好，rcmaker！');

        return $pdf->Output('example_002.pdf', 'I');
    }
}
```

访问 `http://localhost:8680/test/pdf` 即可直接显示生成后的 PDF。

## Output 输出方式

`$pdf->Output($name, $dest)` 的第二个参数用于指定输出方式。当前实现支持：

参数 | 说明
---|---
I | 直接在响应中内联显示 PDF
D | 以附件形式下载 PDF
F | 保存到服务器本地文件，不直接输出响应内容
FI | 先保存到文件，再以内联方式输出
FD | 先保存到文件，再以下载方式输出
S | 直接返回 PDF 二进制字符串
E | 返回 base64 MIME 邮件附件字符串

示例：

```php
return $pdf->Output('report.pdf', 'D');
```

保存到本地：

```php
$pdf->Output(runtime_path() . '/report.pdf', 'F');
```

`F`、`FI`、`FD` 要求父目录已经存在且可写，失败会抛出异常。`runtime/` 适合可以重新生成的文件；需要长期保留的报表应另存到 `phar_path() . '/data/'` 下已创建的目录。不要写入默认只读的包内 `public_path()`。

先保存再下载：

```php
return $pdf->Output(runtime_path() . '/report.pdf', 'FD');
```

## 说明

- `I`、`D`、`FI`、`FD` 在当前框架里会返回响应对象，可以直接 `return`。
- `F` 只负责保存文件，不会返回可下载响应。
- `S` 适合你自己接管二进制输出或进一步处理。
- `E` 适合把 PDF 作为邮件附件内容再交给邮件组件发送。

## 压缩设置

默认开启，通常保持默认即可。需要检查未压缩页面流时，在首次输出前设置：

```php
$pdf->setCompression(false);
// 添加页面、文字等内容。
return $pdf->Output('report.pdf', 'I');
```

`setCompression()` 恢复默认压缩。添加页面后、首次 `Output()` / `Close()` 前仍可切换，不会丢失已添加的内容。输出后再切换不会重写已生成的 PDF。此设置不解码 JPEG、PNG、字体等资源自身的压缩数据，关闭后文件通常更大。

## 跨页边框

默认跨页处保持开口；需要每页闭合时设置 `setOpenCell(false)`：

```php
$pdf = $req->pdf();
$pdf->AddPage();
$pdf->setOpenCell(isopen: false);
$pdf->MultiCell(w: 80, h: 0, txt: str_repeat("Report row\n", 100), border: 1);
return $pdf->Output('rows.pdf', 'I');
```

`true` 不画跨页处的上下边框，`false` 保留各页片段原本指定的边框。仅指定 `'LR'` 不会额外出现上下边框，单页不受影响。普通文本、HTML 单元格和 HTML 表格都适用；设置属于当前文档，事务回滚会还原。兼容在 RC 层实现，不修改第三方源码。

`MultiCell(ishtml: true)` 与 `writeHTMLCell()` 使用同一套公开坐标规则，RTL 只换算一次；不要自行镜像后再传入。

## 列表缩进

`$pdf->setListIndentWidth(8)` 设置 HTML 列表的缩进，单位与文档一致，默认通常为毫米；`0` 不增加缩进，负数恢复自动宽度。返回值为旧版约定的浮点数。设置按文档隔离，事务回滚会还原；列表自身显式配置的 CSS 间距仍按原版规则处理。

`writeHTMLCell()` 的 X 遵循 `setX()`：RTL 非负值从右边缘计算，负 X/Y 按页面边缘换算，`0` 有效；空字符串/null 保留当前位置。不要自行再镜像一次 RTL 坐标。

## 重复图块

PDF 模板是可重复放置的图块，不是 PHP 视图：

```php
$block = $pdf->startTemplate(w: 60, h: 24);
$pdf->Rect(0, 0, 60, 24);
$pdf->Text(4, 6, 'APPROVED');
$pdf->endTemplate();
$pdf->printTemplate(id: $block, x: 15, y: 20, w: 60, h: 24, align: 'N');
```

先调用 `AddPage()`，建议显式设置图块尺寸。绘制图块时使用零边距和单列画布；结束后恢复外层页面、光标、分栏和字体设置，不丢失导入的资源。未结束时再次开启返回 `false`；可以复用已完成的图块，但不能嵌套开启两个活动图块。

`printTemplate()` 支持单边等比缩放，`palign` 可选 `'L'`、`'C'`、`'R'`，`align` 可选 `'T'`、`'M'`、`'B'`、`'N'`，也支持 RTL；不受单元格内外边距偏移。省略 `align` 不移动光标，`N` 移到下一行。未知图块 ID 会报错，不再悄悄遗漏。模板中的 EPS 仍受原有资源授权规则约束。

### 图块事务

图块内也可以试排并回滚；回滚会恢复快照中“图块仍活动”的状态，之后须再次正常结束它：

```php
$block = $pdf->startTemplate(60, 24);
$pdf->Rect(0, 0, 60, 24);
$pdf->startTransaction();
$pdf->Text(4, 6, 'Tentative');
$pdf->endTemplate();
$pdf->rollbackTransaction(true);
$pdf->Text(4, 6, 'APPROVED');
$pdf->endTemplate();
$pdf->printTemplate($block, 15, 20, 60, 24);
```

`true` 原地恢复，也可以用 `$pdf = $pdf->rollbackTransaction(false)` 选取保存的文档。结束恢复后的图块会还原原来的外层页、字体、光标和边距，回到非图块状态后也不影响 EPS 缩放。不要使用只在已回滚内容中创建的图块 ID。这是排版事务，不替代数据库事务，也不自动恢复业务子类的私有属性。

## 备注

- 旧 EPS 向量使用 `$pdf->ImageEps(public_path() . '/logo.eps', 15, 20, 60)`；先调用 `AddPage()`。支持 Illustrator 3/8 风格路径、颜色和常见布局，以及源码/PHAR 公共目录，不执行 PostScript。文字、内嵌位图、AI 9+ 和旧 ImageMagick 栅格化开关不在本轮支持范围；复杂素材建议先转换为 SVG/PNG。文件仍受资源沙箱限制，外置目录需明确授权。
- 同一文档重复使用 EPS 会复用源内容，最多缓存 32 项、8 MiB；淘汰或更改资源策略后重新读取，不跨文档共享。缓存只减少读取，不复用页面绘制结果；需要同名文件的新内容时创建新文档。
- `write1DBarcode()` / `write2DBarcode()` 遇到未知类型、无效内容或超出原生输入限额时会抛出 `RuntimeException`，`getPrevious()` 保留原生原因，不会悄悄返回缺少条码的 PDF。先添加页面，再使用如 `$pdf->write1DBarcode('RC20261104', 'C128', 10, 20, 80, 18)`；不要忽略错误后继续交付单据。独立 `get_Barcode()` 工厂仍使用原生异常类型。
- 当前实现已经为 TCPDF 注入了 request，上述输出模式在框架响应链里可直接工作。
- 如果 TCPDF 类文件加载失败，框架会抛出异常。
- 字体子集默认开启；需要关闭时，在选择字体和排版前调用 `$pdf->setFontSubsetting(false)`。自定义 TrueType 字体使用变体字形时，需包含相应 cmap14 映射并用新版导入器重新转换。
- `writeHTML()` 支持 HTML/CSS 子集及百分号/Base64 SVG data URI，不是浏览器渲染器。嵌套图片仍受 `markup_allowed_paths`、`allowed_hosts` 限制，默认不能访问任意本地文件或远程地址。
- 默认分发字体可随程序打包，不需要放在可执行文件旁。当前已验证内置/Composer PHAR 和 Linux x86_64 普通、加密 Micro；这不代表所有字体、复杂排版或 PDF/A 合规已经验收。

当前框架的响应、资源和迁移细节见源码包中的 `vendor/runchance/rcmaker-framework/data/docs/pdf-migration.md`（开发文档不进入默认二进制）。上游 API 参考 [TCPDF 官方项目](https://github.com/tecnickcom/TCPDF) 与 [tc-lib-pdf](https://github.com/tecnickcom/tc-lib-pdf)。
