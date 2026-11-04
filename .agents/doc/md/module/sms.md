# 短信验证码

`sms()` 负责生成、保存和校验验证码，**不负责发送短信**。服务商由业务接入，HTTP 请求使用框架 `curl()`。不要把验证码、缓存内容或答案散列返回浏览器。

## 配置

沿用框架缓存引导 `RC\Helper\Cache\Raw`，业务不要重新初始化。可在 `config/sms.php` 配置：

```php
<?php
return [
    'type' => 1,
    'length' => 6,
    'expire' => 180,
    'ipCheck' => true,
    'maxAttempts' => 5,
    'autoDelete' => true,
    'mobileKey' => 'mobile',
    'codeKey' => 'code',
];
```

| 参数 | 说明 |
| --- | --- |
| `type` | 1 数字；2 小写；3 大写；4 数字+小写；5 数字+大写；6 大小写；7 三者混合 |
| `length` | 1–64 位，登录建议至少 6 位 |
| `expire` | 1–86400 秒；`exp(240)` 调整下一次生成的有效期 |
| `maxAttempts` | 同一次生成的错误答案上限，1–100，默认 5 |
| `ipCheck` | 默认绑定框架请求 IP，支持 IPv4/IPv6 |
| `autoDelete` | 默认正确答案只允许一次成功；旧拼写 `autoDelte` 仍兼容，两者同配以新拼写为准 |
| `mobileKey` / `codeKey` | 从请求读取手机号 / 验证码的字段名 |

缺少配置文件时使用组件默认值。整数配置可用普通整数字符串，布尔配置使用真正的 `true` / `false`。不要把 `expire=0` 当作长期验证码。

## 生成并交给发送服务

下面是控制器动作中的代码，`$req` 由框架传入。`$sendCode` 是业务提供的发送函数，签名为 `($mobile, $code): bool`，只有服务商明确接受才返回 `true`，不是框架自带函数；它的 HTTP 调用必须复用 `curl()`。上线前还要在这个接口配置手机号/IP 配额及必要的图形或滑块验证。

```php
$mobile = validator()->check($req->post('mobile'), ['rule' => 'phone']);
$sms = $req->sms('post')->scene('login')->mobile($mobile);
$code = $sms->create();
try {
    $accepted = $sendCode($mobile, $code) === true;
} catch (\Throwable $exception) {
    $sms->revoke();
    throw $exception;
}
if (!$accepted) {
    $sms->revoke();
    return $req->json(['error' => 'sms_send_failed'])->withStatus(502);
}
return $req->json(['sent' => true]);
```

`create()` 先确认缓存写入，再把验证码交给服务端调用方。发送失败用**创建它的同一个对象**撤销；`revoke()` 不会删掉另一次新生成的验证码。缓存与供应商不是事务，网络确认丢失时不要盲目重复发送收费短信。撤销存储失败也会抛异常，应在服务端记录并处理。

## 校验

生成和校验必须使用相同应用、场景和手机号。默认取值方法仍为旧版的 `get`，新接口建议显式使用 `post`，不要把验证码放到 URL。

```php
$mobile = validator()->check($req->post('mobile'), ['rule' => 'phone']);
$code = validator()->check($req->post('code'), ['rule' => 'string', 'len' => [1, 64]]);
$sms = $req->sms('post')->scene('login')->mobile($mobile)->code($code);
if (!$sms->check()) {
    return $req->json(['error' => 'invalid_sms_code'])->withStatus(400);
}
return $req->json(['verified' => true]);
```

成功只代表验证码通过，接下来还需核对账户状态、权限，再使用框架 Token/JWT 签发登录令牌。验证码应按字符串传递，保留前导零。

| 结果 | 含义 |
| --- | --- |
| `true` | 正确且已按配置确认消费 |
| `false` | 错码、过期、IP 不符或尝试次数受限；可从同一对象的 `getErrorMsg()` 读取业务说明 |
| 异常 | 缺少必要输入、配置或存储失败；不能吞掉后当成功 |

正确答案默认只成功一次；错误答案会增加次数，达到上限也会删除记录。**不是“只有成功才删除”。**错误尝试不延长有效期，`autoDelete=false` 也不能绕过错误上限。

## 场景、手动输入与多进程

```php
$sms = sms($req, 'post')->scene('password_reset')
    ->mobile($mobile)->exp(240);
// 生成后把验证码交给受信任的发送服务，不直接返回给客户端。
$code = $sms->create();
```

手动 `mobile()`、`code()` 优先于从请求取值。每次请求使用新对象，不把持有请求和验证码的对象注册为进程级单例。

键按应用、前缀、场景和手机号分隔编码后散列，不再是 `rcsms + scene + mobile` 的简单拼接。同一组合重新生成会替换旧码，不同应用/场景默认隔离；不同项目共享 Redis 时仍应配置不同缓存前缀。

Windows 开发可用 File；Linux 多进程/多机部署优先共享 Redis，不写死驱动和连接。File 只能在共享同一实际目录的进程间协调，不会自动跨机器共享。代理后的 IP 应先按[可信代理规则](md/request.md)配置，不无条件信任客户端转发头。

## 缓存与升级注意

内置 File、Redis、Memcache、Memcached 提供验证码所需的原子条件更新。自定义缓存必须真正支持 `get()`、`set()` 和 `compareAndSwap()`，不能用先读后写/删冒充原子消费。

缓存不存明文答案，但短验证码仍可被离线穷举，必须保护缓存权限。升级后旧格式验证码失效，用户重新获取即可，不需要清空整个共享缓存库。接口限流、费用控制、服务商 SDK 和账户鉴权仍属于业务，不由短信组件自动补齐。



