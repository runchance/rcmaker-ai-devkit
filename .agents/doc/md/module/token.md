# 令牌与鉴权

rcmaker 内置了基于 JWT 的令牌组件 `RC\Helper\Token`，可用于登录签发、鉴权校验、刷新令牌以及多 guard 认证。

常用入口有两个：

- 请求注入：`$req->token()`
- 助手函数：`token($req, $guard = null, $cache = null)`

## 前置条件

仅在开启单设备登录时需要缓存；普通 Bearer 多设备登录不会初始化或访问缓存。按实际使用方式载入引导类：

```ini
[bootstrap]
load[] = RC\Session
load[] = RC\Helper\Cache\Raw
```

说明：

- `RC\Session` 用于 `type = Session` 场景。
- `RC\Helper\Cache\Raw` 用于本页示例开启的 `is_single_device = true` 场景；如果向 `token($req, $guard, $cache)` 传入兼容缓存实例，也可以不依赖默认缓存引导。组件通用默认值是 `false`，项目配置可覆盖它。

## 配置文件

配置文件位于 `config/token.php`。

下面是可用于新项目的配置示例。密钥从环境配置读取，必须先生成，不能使用旧版本自带的示例字符串：

```php
<?php

return [
    'msg' => [
        'key_not_exist' => '缺少key',
        'signature_verification_failed' => 'token验证失败',
        'signature_verification_before_invalid' => 'token签名尚未生效',
        'access_expired' => 'token已过期！',
        'token_format_error' => 'token格式错误',
        'signed_in_on_another_device' => 'token在其他设备使用',
        'request_without_info' => '请求未携带信息',
        'illegal_info' => '非法的信息',
        'refresh_token_valid' => '用于刷新的token无效',
        'refresh_token_invalid_yet' => '用于刷新的token尚未生效',
        'refresh_token_expired' => '用于刷新的token已经过期',
        'refresh_token_format_error' => '用于刷新的token格式错误',
    ],
    'default' => 'api',
    'api' => [
        'signer' => 'HS256',
        'type' => 'Bearer',
        'keyName' => 'token',
        'access_secret_key' => rcEnv('token.access_secret_key', ''),
        'access_expired' => 7200,
        'refresh_secret_key' => rcEnv('token.refresh_secret_key', ''),
        'refresh_expired' => 604800,
        'refresh_disable' => false,
        'iss' => 'rcmaker.runchance.com',
        'leeway' => 60,
        'is_single_device' => true,
        'cache_token_time' => 604800,
        'cache_token_prefix' => 'RC:AUTH:TOKEN:',
        'access_private_key' => null,
        'access_public_key' => null,
        'refresh_private_key' => null,
        'refresh_public_key' => null,
    ],
];
```

几个关键点：

- `default` 为默认 guard，当前是 `api`。
- 每个 guard 都要明确配置自己的密钥。空数组只继承通用默认字段，不会继承 `api` 的密钥。
- 当前仓库默认 `type` 实际是 `Bearer`，不是 `Session`。
- 示例开启 `is_single_device`，同一账号、同一 guard 只保留最后一次登录会话，和 IP 无关。

先执行两次下面的命令，分别生成 access、refresh 密钥，再将结果写入 `.env` 的 `[token]` 节：

```shell
php -r "echo bin2hex(random_bytes(64)), PHP_EOL;"
```

```ini
[token]
access_secret_key = "填入第一次生成的随机密钥"
refresh_secret_key = "填入第二次生成的随机密钥"
```

> [!WARNING]
> 上面的中文是占位说明，不是可用密钥。不要把 `random_bytes()` 放进配置文件每次启动重新生成；同一服务的所有进程和节点必须使用相同、稳定的配置。密钥不要提交到公开仓库。

常用配置项说明：

参数 | 类型 | 说明
---|---|---
default | string | 默认 guard 名称
signer | string | 签名算法，支持 `HS256/384/512`、`RS256/384/512`、`PS256`、`ES256/384`、`ES256K`、`EdDSA`
type | string | 客户端取 token 的方式，支持 `Bearer`、`Header`、`Get`、`Post`、`Cookie`、`Session`
keyName | string | token 参数名或键名，默认 `token`
access_secret_key | string | HMAC 模式 access token 密钥
refresh_secret_key | string | HMAC 模式 refresh token 密钥
access_expired | int | access token 过期秒数
refresh_expired | int | refresh token 过期秒数
refresh_disable | bool | 是否禁用 refresh token
iss | string | 签发者；验证时必须与配置一致
leeway | int | 时间偏差冗余秒数
is_single_device | bool | 是否开启单设备登录
cache_token_time | int | 单次登录会话最长有效秒数；刷新令牌不会延长此缓存期限
cache_token_prefix | string | 单设备登录缓存前缀
access_private_key / access_public_key | string|null | 非对称签名 access 密钥文件路径
refresh_private_key / refresh_public_key | string|null | 非对称签名 refresh 密钥文件路径
cookie_path / cookie_domain | string | Cookie 路径和域，默认 `/` 与空字符串
cookie_secure / cookie_http_only | bool | 默认 `false` / `true`；HTTPS 环境应设 `cookie_secure=true`

注意：

- `HS256/384/512` 分别要求至少 32/48/64 字节的密钥，必须使用随机生成的秘密值。框架不再提供内置 HMAC 密钥。
- 使用 `RS*`、`PS256`、`ES*`、`EdDSA` 时，需要配置对应私钥和公钥文件路径；RSA 至少 2048 位。

## 算法切换和证书生成

Token 支持以下算法：

- `HS256`
- `HS384`
- `HS512`
- `RS256`
- `RS384`
- `RS512`
- `PS256`（需 `composer require phpseclib/phpseclib:^3.0`）
- `ES256`
- `ES384`
- `ES256K`（secp256k1）
- `EdDSA`

`EdDSA` 需要 Sodium 扩展，配置中的旧写法 `EDDSA` 仍可识别。`ES512` 不受当前 JWT 库支持。直接使用 `RC\Helper\Jwt\JWT/JWK/Key` 时保留上游 API；框架已内置稳定版库，通常不需要另装 JWT 包。

切换到非对称算法后，需要生成密钥文件。优先启动框架交互工具：

```shell
php index.php interact
```

在主菜单选择 `4. 生成证书 / Token 签名密钥`，再选择 `RS256`、`EDDSA` 或其他算法。框架会直接使用 OpenSSL 或 Sodium，并在 `ssl` 目录下生成密钥。

若 Windows 独立 PHP 提示找不到 OpenSSL 配置，请在交互提示中填写有效的 `openssl.cnf` 路径；不是 JWT 密钥格式错误。密钥文件在进程内缓存，更换文件内容后应重启相关 APP 进程组。

> [!WARNING]
> `scripts/tokenKey.php` 仅作为传统兼容入口保留，随时可能删除。尚未迁移的自动化流程可查阅 [传统 Token 密钥脚本](md/scripts/tokenKey.md)，新项目不要依赖该脚本。

生成成功后会在 `ssl` 目录下得到 `.key` 和 `.pub` 文件，例如：

```text
ssl/RS256_413310.key
ssl/RS256_413310.pub
```

然后把绝对路径配置到对应字段。下面是独立的非对称配置示例，实际部署路径不能来自客户输入；二进制部署的私钥应放在程序外部的受控目录：

```php
return [
    'default' => 'api',
    'api' => [
        'signer' => 'RS256',
        'access_private_key' => '/path/to/ssl/RS256_413310.key',
        'access_public_key' => '/path/to/ssl/RS256_413310.pub',
        'refresh_private_key' => '/path/to/ssl/RS256_998877.key',
        'refresh_public_key' => '/path/to/ssl/RS256_998877.pub',
    ],
];
```

## 客户端校验类型

`type` 决定了框架从哪里读取客户端 token。

### Bearer

标准 JWT 认证方式，请求头示例：

```http
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOi...
```

### Header

从自定义请求头读取，键名由 `keyName` 决定：

```http
token: eyJ0eXAiOiJKV1QiLCJhbGciOi...
```

### Get

从查询参数读取：

不建议用于正式环境的登录令牌，URL 容易进入浏览器历史、代理日志和 Referer。

```text
http://127.0.0.1:8680/api/getuser?token=eyJ0eXAiOiJKV1QiLCJhbGciOi...
```

### Post

从表单或请求体参数读取：

```text
token=eyJ0eXAiOiJKV1QiLCJhbGciOi...
```

### Cookie

调用 `$token->set()` 或 `$token->reSet()` 后：

- access token 会自动写入 `keyName`
- refresh token 会自动写入 `keyName_refresh`

后续请求会自动携带这两个 cookie。

默认设置 HttpOnly，前端无需读取令牌内容。使用 Cookie 或 Session 鉴权的写操作还需校验 CSRF；JWT 本身不提供 CSRF 防护。

### Session

调用 `$token->set()` 或 `$token->reSet()` 后：

- access token 会自动写入 session 的 `keyName`
- refresh token 会自动写入 session 的 `keyName_refresh`

后续请求会自动从 session 中提取。

## 如何使用

### 生成令牌

```php
<?php
namespace app\index\controller;

/** 登录凭据已核对后签发令牌的示例，不是完整公开登录接口。 */
class tokenIssueExample
{
    /** 演示签发；真实项目的数据必须来自已经验证的账户记录。 */
    public function token_set($req)
    {
        $token = $req->token();
        $data = [
            'key' => 'user_id_123',
            'user_id' => 123,
            'user_name' => 'rcmaker',
        ];

        return $req->json($token->set($data));
    }
}
```

说明：

- `data['key']` 是必填的非空字符串或整数账号标识，允许 `0`。签发前应先完成密码等登录凭据校验，不能直接照抄示例作为公开登录接口。
- 单设备登录开启时，框架把账号、guard 与本次随机登录会话绑定，用于“后登录顶掉前登录”。
- JWT 仅签名、不加密，不要在 data 中放密码、密钥等秘密信息。

返回结构示例：

参数 | 类型 | 说明 | 示例值
---|---|---|---
guard | string | 当前 guard | api
token_type | string | 当前取 token 方式 | Bearer
expires_in | int | access token 有效期，单位秒 | 7200
access_token | string | 访问令牌 | eyJ0eXAiOiJKV1QiLCJhbGci...
refresh_token | string | 刷新令牌，`refresh_disable=false` 时返回 | eyJ0eXAiOiJKV1QiLCJhbGci...

### 验证令牌

```php
<?php
namespace app\index\controller;

use RC\Exception\AuthException;

/** 通过配置的 Bearer 等传输方式读取访问令牌。 */
class tokenVerifyExample
{
    /** 鉴权失败返回 401，不向客户端返回底层诊断细节。 */
    public function token_get($req)
    {
        $token = $req->token();

        try {
            return $req->json($token->get());
        } catch (AuthException $exception) {
            return $req->json(['error' => 'invalid_token'])->withStatus(401);
        }
    }
}
```

说明：

- `get()`、`verify()`、`reSet()` 对外都会把鉴权失败统一转成 `RC\Exception\AuthException`。
- 公开使用时直接捕获 `AuthException` 即可，不需要在业务里分别捕获底层 JWT 异常。

如果只取某个字段：

```php
$userId = $req->token()->get('user_id');
```

### 刷新令牌

```php
<?php
namespace app\index\controller;

use RC\Exception\AuthException;

/** 使用刷新令牌续签，不重新建立已被顶掉的登录会话。 */
class tokenRefreshExample
{
    /** 刷新失败返回 401；客户端需要重新登录或处理凭据失效。 */
    public function token_reset($req)
    {
        $token = $req->token();

        try {
            return $req->json($token->reSet());
        } catch (AuthException $exception) {
            return $req->json(['error' => 'invalid_refresh_token'])->withStatus(401);
        }
    }
}
```

刷新时的注意事项：

- `reSet()` / `refreshToken()` 校验的是 refresh token，不是 access token。
- `Bearer`、`Header`、`Get`、`Post` 模式下，需要把 `refresh_token` 按当前 `type` 对应的方式传给服务端。
- `Cookie`、`Session` 模式下，框架会自动从 `keyName_refresh` 对应的 cookie 或 session 键读取 refresh token。
- 访问令牌与刷新令牌不能互换，即使两者误用了相同密钥，也会校验签名中的用途标识。
- 刷新不等于重新登录：单设备模式沿用原登录会话，不会恢复已被顶掉的会话，也不会延长 `cache_token_time`。这不是一次性 refresh token 机制，旧刷新令牌在原有效期和会话有效期内仍可使用。

当前实现中，刷新后的返回结构与生成令牌保持一致，也会返回：

- `guard`
- `token_type`
- `expires_in`
- `access_token`
- `refresh_token`（未禁用时）

### 切换多点令牌

```php
<?php
namespace app\index\controller;

/** 指定已经配置的其他 guard。 */
class tokenGuardExample
{
    /** 未配置密钥的 admin guard 不能沿用 api guard 的密钥。 */
    public function token_reset($req)
    {
        $token = $req->token('admin');
        return $req->json($token->get());
    }
}
```

这里的 `admin` 对应 `config/token.php` 里的 guard 名称。

## 备注

- 若 `user`、`admin` 只配置少量字段，未配置部分使用通用默认值，但不会获得其他 guard 的密钥。
- `refresh_disable=true` 时既不签发刷新令牌，也拒绝刷新令牌验证和刷新操作。
- `is_single_device=false` 时无需缓存，令牌在签名和有效期验证通过后可用于多设备。

## 单设备登录

设置 `is_single_device=true`，并加载缓存组件，或通过 `token($req, $guard, $cache)` 传入兼容缓存对象。

- 同账号、同 guard 后登录会使旧 access/refresh 令牌一起失效，即使两次登录来自同一个 IP。
- 同一登录切换网络、IP 改变不会被当成新设备。这里约束的是登录会话，不是物理硬件。
- 不同 guard 各自独立；不同 APP 进程组如共用一个 guard，必须共享密钥、签发者配置和缓存。
- Windows 单机开发可用文件缓存，Linux 多进程、多节点部署建议用共享 Redis。清除缓存或会话到期会使对应令牌失效。
- 缓存写入失败不会返回“登录成功”；验证时缓存缺失或不可用也不会放行。

## 旧版本升级

本次升级内置 `firebase/php-jwt 7.2.1`，不再使用修改过的旧库。上游源码保持原样，兼容代码放在 RC 适配层。

1. 替换旧示例密钥，确认密钥长度和各 guard 配置。升级不会擅自改写项目的 `config/token.php`。
   本仓库默认配置现从环境读取密钥；旧项目若仍有演示字符串，须主动更新对应配置。不要复制生产密钥到示例、测试或版本库。
2. 旧令牌缺少 guard、用途和会话标识，升级后需要重新登录；不要通过放宽验证继续接受旧令牌。
3. 旧 IP 缓存记录不再参与验证。公共 `cacheToken()` 仅保留旧缓存写入接口，不能用它创建或撤销新版登录会话。
4. 初次签发 Cookie/Session 令牌现在会同时保存刷新令牌；`get('字段')` 可正确返回标量或 null。

开发者若在 Composer 中显式安装 JWT，需使用兼容的 `^7.2.1` 稳定版；框架优先使用 Composer 包。参考 [JWT 上游发布说明](https://github.com/googleapis/php-jwt/releases/tag/v7.2.1)。
