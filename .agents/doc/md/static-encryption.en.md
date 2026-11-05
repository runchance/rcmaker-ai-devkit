# Static Asset Encryption

[简体中文](md/static-encryption.md)

Protect HTML, JS, CSS, images and other static files at rest and inside a packaged executable. Names and extensions stay unchanged; RCMAKER authenticates and decrypts content before serving or preloading it.

**This does not prevent browser inspection or copying.** Browsers receive ordinary plaintext assets. A key distributed with an executable is not guaranteed to resist extraction. PHP source protection remains a separate feature.

## Interactive Workflow

1. Back up original assets and keys, and stop the affected application.
2. Run `php index.php interact`; choose `7. 加密静态应用资源`.
3. Select a configured static application or a directory, then all files (`*`) or selected extensions.
4. Choose the algorithm, profile and output directory. Explicitly confirm replacement.
5. Restart, inspect actual pages/assets, then build the executable.

In-place encryption of a configured application creates its binding automatically. A separate output directory or a manually selected directory does not switch a running application: set its `document_root` and `static_encryption` explicitly. The tool prepares and verifies all outputs privately, then publishes assets and config together with rollback on ordinary synchronous failures. This is not live deployment or power-loss recovery.

Use a dedicated static APP group and enable `enable_static_preload`. Add image extensions to `static_preload_extensions` if they should also be preloaded. Encryption selection and preload selection are independent. Files not warmed due to extension/time limits are decrypted per request. Linux warms before fork; Windows warms each replica independently. No plaintext disk cache is created.

## Configuration

The tool owns literal-data `config/static_assets_generated.php`. Developer configuration in `config/static_encryption.php` overrides matching generated entries and is not rewritten:

```php
return [
    'profiles' => [
        'admin_assets' => [
            'algorithm' => 'aes-256-gcm',
            'key_id' => 'v1',
            'keys' => ['v1' => rcEnv('static.admin_key')],
            'extensions' => ['html', 'js', 'css', 'jpg'],
            'max_file_size' => 16 * 1024 * 1024,
        ],
    ],
    'applications' => ['admin' => 'admin_assets'],
];
```

Keys must explicitly encode exactly 32 random bytes as `base64:` or `hex:`. Plain passwords are rejected. `RC\StaticFile\Cipher::generateKey()` generates a suitable key. Back up keys and do not publish them in a public repository.

`aes-256-gcm` requires OpenSSL with GCM; `xchacha20-poly1305` requires sodium. Both authenticate the version/algorithm/key/length header and file content, using a fresh nonce per encryption. Absolute paths and filenames are not authenticated identities, so files can move across supported OSes and PHAR paths.

Repeated encryption authenticates existing ciphertext first. Rotation adds a new key ID and retains old keys; old algorithms/IDs remain readable. Keep keys until every old release/file is retired. An existing profile's extension policy cannot change because other directories may share it. Use original assets and a new profile for a different policy.

## Delivery Boundaries

The default limit is 16 MiB plaintext per file. Larger configured limits require corresponding runtime memory. Authentication completes before any plaintext is returned; this is not streaming video encryption. Normal GET, HEAD, gzip and Last-Modified requests work. Range may fall back to a complete `200` response, not partial decryption.

Selected plaintext, missing keys and authentication failures fail closed. Unselected extensions may remain plain. PHP executables, `.env`, symlinks and junctions are rejected as encryption input; encrypted static applications do not execute PHP files.

Use existing `public_path()` rules. `public/` and `config/` are included in binary builds; packaged ciphertext can be served directly from PHAR. Do not put required keys in the excluded `data/` directory. Consider PHP source protection to avoid distributing literal key configuration, or reference a separately provided deployment environment. Neither approach is an unbreakable licensing mechanism.
