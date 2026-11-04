# 邮件发送

使用 `mailer()` 或 `ML()`，无需另装邮件组件。底层复用原版 PHPMailer，RCMAKER 负责草稿隔离与连接释放。

> **一封邮件，保存一个对象。**每次 `mailer()` 都返回新对象；不要分开调用 `mailer()->to(...)`、`mailer()->body(...)`、`mailer()->send()` 来拼一封邮件。

## 配置 SMTP

在 `config/mailer.php` 配置连接。以下为需要账号认证的 STARTTLS 示例；主机、端口和加密方式以服务商要求为准，账号密码放在部署配置中。

```php
<?php
return [
    'default' => [
        'Mailer' => 'smtp',
        'Host' => rcEnv('mail.host', 'smtp.example.com'),
        'Port' => rcEnv('mail.port', 587),
        'SMTPAuth' => true,
        'Username' => rcEnv('mail.username', ''),
        'Password' => rcEnv('mail.password', ''),
        'SMTPSecure' => 'tls',
        'Timeout' => 10,
        'SMTPKeepAlive' => false,
        'SMTPDebug' => 0,
        'Exception' => false,
        'Language' => 'zh_cn',
        'CharSet' => 'utf-8',
    ],
];
```

`tls` 通常对应 STARTTLS，`ssl` 对应隐式 TLS，不能只改端口而不核对服务商要求。保持证书和主机名校验，不要用关闭校验来解决部署证书问题。也支持 `mail`、`sendmail`、`qmail`，但这些本地传输需要系统提供邮件程序；打包 PHP 不会自动安装邮件服务器。

## 发送一封邮件

以下代码放在控制器动作内，`$req` 由框架传入。示例地址替换为服务商允许的发件地址和实际收件人。

```php
$mail = mailer();
try {
    $sent = $mail->from('service@example.com', 'Service')
        ->to('customer@example.com')
        ->subject('报告已生成')
        ->body('<p>您的报告已生成。</p>')
        ->send();
    if (!$sent) {
        // 在服务端记录 $mail->getError()，不要把账号、路径或上游原始错误返回给客户。
        return $req->json(['error' => 'mail_submit_failed'])->withStatus(502);
    }
    return $req->json(['submitted' => true]);
} finally {
    $mail->close();
}
```

`send()` 返回布尔值，即使配置 `Exception => true` 也一样；但构建草稿时，无效地址等仍可能抛出邮件异常。成功表示提交接口接受，不保证最终送达。读取错误必须使用刚才发送的同一个对象，并在 `close()` 或开始下一封草稿之前读取。

## 地址、附件与纯文本

这些方法都作用于同一个 `$mail`，可在发送前组合使用：

```php
$mail = mailer();
$mail->from('service@example.com', 'Service');
$mail->to(['tom@example.com', 'Jerry' => 'jerry@example.com']);
$mail->cc('copy@example.com')->bcc('archive@example.com');
$mail->subject('通知')->isHtml(false)->body('这是一封纯文本通知。');
```

| 操作 | 方法与别名 |
| --- | --- |
| 收件人 / 发件人 | `to()` / `t()`；`from()` / `f()` |
| 主题 / 正文 | `subject()` / `sb()` / `s($subject)`；`body()` / `b()` |
| HTML 开关 | `isHtml()` / `ih()`，默认开启 |
| 附件 | `addAttachment($path, $name)` / `a()`，支持路径列表或“下载名 => 路径” |
| HTML 转换 | `msgHTML($html, $basedir)` / `mh()`，不是 HTML 清洗器 |
| 发送 / 错误 | `send()` / `s()`；`getError()` / `e()` |

附件路径、HTML 的基础目录必须由开发者控制。PHPMailer 不直接接受 `phar://` 附件路径；包内资源用框架路径函数读取字节，再通过当前草稿的原生接口添加：

```php
$mail = mailer();
$native = $mail->getMailer();
$native->addReplyTo('support@example.com');
$native->addStringAttachment('id,name' . "\n" . '1,Tom', 'report.csv', 'base64', 'text/csv');
$native->AltBody = '您的报告已生成。';
$mail->from('service@example.com')->to('customer@example.com')
    ->subject('报告')->body('<p>请查收附件。</p>');
```

上面只准备草稿；完成后仍通过 `$mail->send()` 发送并在 `finally` 中关闭。`getMailer()` 返回的原生对象只属于当前草稿，不要跨请求保存；直接调用原生发送方法不等同于经过完整的 RC 草稿生命周期。

## 批量发送与连接复用

配置 `SMTPKeepAlive => true` 后，保留同一个对象顺序发送，最后再关闭：

```php
$mail = mailer();
try {
    foreach ($recipients as $address) {
        if (!$mail->from('service@example.com')->to($address)
            ->subject('通知')->body('有一条新通知。')->send()) {
            throw new \RuntimeException('Mail submission failed.');
        }
    }
} finally {
    $mail->close();
}
```

每次发送都会清空本封收件人、附件、正文等草稿字段，恢复配置默认值。正常成功的顺序发送可复用连接；失败或调用原生高级接口后，不把连接带到下一封。并发任务使用不同对象，不能重入修改正在发送的对象。

`mailer('notifications')` 选择配置中的其他连接，但仍创建新对象。`instance()` 和 `clone` 也返回按当前配置创建的空草稿，不复制待发内容。

> **不要自动重发失败邮件。**部分收件人可能已被接受，或服务器接收后才发生网络/回调错误；失败不等于无人收到。应结合服务端记录判断，避免重复投递。

更多认证、DKIM、S/MIME 与 MIME 选项见 [PHPMailer 官方说明](https://github.com/PHPMailer/PHPMailer/tree/v7.1.1)。RC 保留原版协议实现，不另造一套邮件引擎。
