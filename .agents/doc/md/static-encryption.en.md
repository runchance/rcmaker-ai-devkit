# Static Asset Encryption

[简体中文](md/static-encryption.md)

Protect HTML, JS, CSS, images and other static files at rest and inside a packaged executable. Names and extensions stay unchanged; RCMAKER authenticates and decrypts content before serving or preloading it.

**This does not prevent browser inspection or copying.** Browsers receive ordinary plaintext assets. A key distributed with an executable is not guaranteed to resist extraction. PHP source protection remains a separate feature.

## Interactive Workflow

For an encrypted delivery with plaintext development sources, choose build option 1. Static protection defaults to enabled when static roots exist, selecting all applications/files; it is independent of PHP source encryption and supports app/extension/algorithm selection. Only the private build copy changes. Existing ciphertext is authenticated before rekeying. Packaged-only `config/static_assets_build.php` binds the chosen apps without rewriting source config; overlapping roots must be selected together. Paths and preload settings remain unchanged. PHP files are skipped and retain their existing entry/`enable_static_php` behavior; use PHP source encryption to protect them and the key configuration.

The separate directory workflow remains available:

1. Back up original assets and keys, and stop the affected application.
2. Run `php index.php interact`; choose `6. 加密静态应用资源`. Exit is now option 7 (also the default).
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

Selected plaintext, missing keys and authentication failures fail closed. Unselected extensions may remain plain. Standalone directory encryption rejects PHP executables, `.env`, symlinks and junctions, and does not execute static PHP. Build-only protection skips PHP and preserves the original PHP execution policy.

Use existing `public_path()` rules. `public/` and `config/` are included in binary builds; packaged ciphertext can be served directly from PHAR. Do not put required keys in the excluded `data/` directory. Consider PHP source protection to avoid distributing literal key configuration, or reference a separately provided deployment environment. Neither approach is an unbreakable licensing mechanism.

## Measured Impact

On 2026-11-05, a dedicated Ubuntu host ran PHP 8.5.12 / rcmaker CLI runtime with one APP worker, 32 concurrent connections, two pinned PHP/curl-multi clients and three alternating rounds. All approximately 1.24 million timed responses across 36 samples matched; no HTTP/client errors occurred. Results include the per-process cipher-capability check optimization. Median RPS:

| Asset | Plain/preloaded | Encrypted/preloaded | Plain/live | Encrypted/live |
| --- | ---: | ---: | ---: | ---: |
| ~8 KiB JS | 17,610 | 17,008 | 9,063 | 9,128 |
| Same JS, gzip | 18,799 | 19,583 | 6,954 | 4,990 |
| ~64 KiB image | 12,366 | 11,531 | 6,843 | 4,497 |

Preloaded throughput was comparable, not guaranteed identical: JS/image medians were about 3.4%/6.8% lower and gzip about 4.2% higher; variation does not prove encryption makes serving faster. Without preload, JS was roughly unchanged while gzip/image were about 28%/34% lower. This measures complete file/authentication/response/compression paths, not only AES cost. Uncached plaintext gzip also compresses per request; neither path automatically caches content after its first visit. Configure preload extensions/budgets; builds do not silently expand them. These are source/disk-path measurements, not universal hardware, uncached PHAR or sustained-capacity guarantees.
