# Delivery And Source Protection

This DevKit and `.agents/doc/` target the unified `runchance/rcmaker-php` package. Do not scaffold the retired split shell/framework layout. Existing projects use the explicit migration guide rather than a blind dependency replacement.

The minimum is PHP 8.5.12, including CLI/FPM and packaged binaries; there is no 8.5.x upper bound. The artifact server currently offers the 8.5 series, which is a download choice, not the framework version constraint. Use stable third-party releases, never development branches or prereleases. Verify the installed requirements before migration; do not silently raise an existing project's runtime requirements.

## Distinguish The Artifacts

| Purpose | Linux x86_64 example | Linux AArch64 example |
| --- | --- | --- |
| Standalone PHP runtime archive | `php8.5-linux-x86_64.zip` | `php8.5-linux-aarch64.zip` |
| Micro SFX archive used to build one executable | `php8.5-micro-linux-x86_64.zip` | `php8.5-micro-linux-aarch64.zip` |
| Source-protection tool archive | `rcmakerbeast-linux-x86_64.zip` | `rcmakerbeast-linux-aarch64.zip` |

Every archive contains exactly one file. Runtime archives contain `php` or `php.exe`, Micro archives contain `micro.sfx`, and protection-tool archives contain `rcmakerbeast` or `rcmakerbeast.exe`. Never substitute the standalone runtime for `micro.sfx` in packaging logic.

The filename grammar is `php{version}-{platform}-{arch}.zip`, `php{version}-micro-{platform}-{arch}.zip`, and `rcmakerbeast-{platform}-{arch}.zip`. Supported targets are Linux x86_64/AArch64, macOS x86_64/AArch64, and Windows x86_64. Artifacts are downloaded from `https://rcmaker.runchance.com/download/`. The single-file Composer bootstrap is downloaded directly from `https://rcmaker.runchance.com/download/composer`; it is not a ZIP artifact and does not use platform or architecture suffixes.

Prefer installing the selected executable tools under `/usr/local/bin` on Linux and invoking their stable command names. Confirm execute permissions and architecture with system tools before debugging the application.

## Build A Standalone Application

For guided local operations, prefer the framework-native interactive console:

```bash
php index.php interact
```

The interactive implementation lives under `RC\Cli` and directly performs artifact download, binary construction, source protection, systemd management, and token-key generation. It must not include, require, spawn, or otherwise depend on `scripts/*.php`. Treat `interact` as the maintained default for local delivery work and user-facing instructions. Every platform uses `index.php`; on Windows, `RC\Cli\WindowsRuntime` owns supervision and child startup inside the framework package. Never add runtime logic to the deprecated project-root `windows.php`.

New projects do not generate `scripts/*.php`. Do not recommend those legacy entries or assume they exist. Read the legacy script documents only for an explicitly requested existing workflow; never add new script dependencies to the unified package.

Encryption executes the protection tool for the build host; its protected PHP payload is platform-independent. The Micro SFX still follows the selected target platform and architecture, so protected binaries may be cross-built. For current behavior, inspect `RC\Cli\Interactive` and its command classes. Inspect `scripts/` only for an explicitly requested legacy fallback; do not use those files as the source of truth for the framework-native workflow.

CLI is the default artifact. Use `build/rcmaker.bin` on Linux/macOS and `build/rcmaker.exe` on Windows. Keep deployment `.env` beside the executable when the project uses external overrides. Keep production credentials out of the package.

The binary builder excludes known non-runtime inputs by default: Markdown/reStructuredText/source maps; AI, IDE and VCS directories; root build, data, runtime, scripts, tests, tools, coverage, Node modules and official-site sources; Composer/npm manifests and development-tool configuration; and dependency tests, examples, benchmarks and docs under `vendor/`. User-supplied exclusions are additional to this policy.

Do not broaden the default policy to all JSON, YAML, XML, certificates, templates or `public/` assets because applications may load them at runtime. `.env` and `.env.*` are excluded by default, not embedded. Put only necessary deployment overrides beside the executable; do not copy the full `.env.example` or real development credentials automatically.

Full component packaging is the default. Interact can select PDF, Pinyin, Excel, captcha, template engines, mail and QR/barcode, then save choices in `config/build.php`. Shared dependencies are retained automatically; additional Composer packages are not inferred unused or removed. AutoForm Excel export still needs the Excel component. Do not omit a component solely because a source scan misses its indirect callers.

All builds omit source-only framework entry points, project templates, initialization/migration and build/download tools. Never exclude the whole `Cli/` directory: Banner, Windows process management and Filesystem are runtime dependencies, as is `Project/Platform.php`. Packaged interact explicitly refuses source-only operations. See `.agents/doc/md/build-components.md` for settings and failure behavior.

## Desktop from rcmaker v1.1.0

Read the local [Desktop manual](../../../doc/md/desktop.md) before configuring a build.

1. Use the existing static application. Check its in-project `document_root`, index file and HTTP URL. Bind a dedicated `type=app` group only if it needs its own port or lifecycle. A packaged Desktop URL uses the selected group's loopback HTTP address. A host-bound app must allow `localhost` or `127.0.0.1`.
2. Use `config/desktop.php` for window settings. The explicit menu choice takes precedence, then the default comes from `desktop.app`, the first eligible app marked `desktop => true`, or the first eligible static app. Retain `close_action => 'exit'` unless the requested behavior and target runtime support the tray.
3. Run `php index.php interact`, choose Desktop and the target architecture. The target Micro provides `rcdesktop`; the host PHP does not need that extension. Linux needs the Desktop Micro variant. Windows and macOS use the established filenames. Source encryption still selects its tool by build host.
4. Verify opening, page loading and closing on the target device. The GUI starts after the PHP workers and loads the selected page after HTTP 2xx. A default close should stop this application instance. Desktop startup errors go to `runtime/logs/desktop.log`. Check Windows WebView2, Linux GTK 3 / WebKitGTK 4.1 and macOS Finder launch as applicable.

| Target | Desktop output |
| --- | --- |
| Windows x86_64 | `build/rcmaker-desktop.exe` |
| Linux x86_64 / AArch64 | `build/rcmaker-desktop.bin`, launched in a graphical session |
| macOS Intel / Apple Silicon | `build/rcmaker-desktop.app` for Finder and `build/rcmaker-desktop.bin` for Terminal |

On Windows hosts, the macOS build also creates `rcmaker-desktop.app.zip` with executable permissions recorded in the archive. macOS uses the directory containing the `.app` or `.bin` for external `.env`, `runtime/` and default `data/`. Keep the directory writable and preserve it across upgrades.

### Repeatable builds from a script

Use the interactive menu for a one-off build. If the project needs a repeatable build for a known target, a PHP script under `data/scripts/` can bootstrap the source project and call the same builder. This example builds the registered `desktop` application for macOS Apple Silicon.

```php
<?php

declare(strict_types=1);

define('IS_SCRIPT', true);
$root = dirname(__DIR__, 2);
require $root . '/index.php';

$result = \RC\Cli\BuildBinary::execute($root, [
    'mode' => 'desktop',
    'platform' => 'macos',
    'arch' => 'aarch64',
    'desktop-app' => 'desktop',
], static function (string $line): void {
    fwrite(STDOUT, $line . PHP_EOL);
});

fwrite(STDOUT, ($result['macos_app_zip'] ?? $result['macos_app_path'] ?? $result['path']) . PHP_EOL);
```

For a file named `data/scripts/build-desktop.php`, run `php -d phar.readonly=0 data/scripts/build-desktop.php` from the project root. Script mode loads the project's configured bootstrap, so run it against the intended build environment. Set `mode` to `cli` and omit `desktop-app` for a CLI artifact. Reuse existing `config/build.php` choices. Set source or static encryption explicitly if requested, using the [interactive tools manual](../../../doc/md/interact.md) for the options. Return the produced path from the result and distinguish a packaged artifact from a device-tested artifact.

## Packaged Runtime Behavior

- Resolve mutable persistent application data through `phar_path() . '/data'`, creating the directory when absent. Read shipped code and immutable seed resources from their packaged code/resource path. Root `data/` is excluded by default: required seeds must either be included as runtime resources and imported on first run, or explicitly shipped separately according to the deployment contract. Do not assume a developer's existing data directory is present on a clean host.
- `runtime/` is disposable and rebuildable; `data/` is persistent and must survive cache cleanup, restart, upgrade and redeployment.
- A packaged application does not provide source-code reload. Rebuild and restart after source changes.
- Configuration loaded at startup still requires the affected process group to restart.
- Verify writable runtime/log/upload paths on the target host.
- Verify native extensions, CA certificates, timezone data, fonts, shared libraries and external commands needed by the application.
- Smoke-test signals, graceful shutdown, process supervision, logging, health checks and reverse-proxy forwarding.
- Build and test each supported CPU architecture; filename selection alone cannot make an x86_64 binary run on AArch64.

## Initialization And Migration Boundaries

- Determine whether the project already has initialization/migration support; reuse one owner for that responsibility. Components such as database bootstrap initialize connectivity, not necessarily application tables, roles or seed records.
- If first-run initialization is required, run it once under an inter-process lock before workers depend on its schema. Keep `index.php` as minimal orchestration of a named application initializer, not a growing collection of repair SQL and historical branches. Do not require a second manual launch after successful initialization.
- An initialization marker, if used, is published only after required schema/seeds are durable. An empty directory or marker alone does not prove the selected database is initialized; later migrations must still run. Failed or concurrent initialization must be recoverable without overwriting existing users or regenerating their credentials.
- Use newly numbered migrations for changes to already-deployed schemas. Do not edit applied migration content or turn off checksum validation to silence failures.
- Distinguish archive/executable integrity from migration identity. Rebuilding or encrypting an identical logical migration can change artifact bytes; if checksums are used, define a stable source/content manifest and separately validate the package. Do not hash the entire executable as each migration's checksum, and do not silently accept genuinely changed migrations.
- Test clean data, interrupted initialization, normal second start and existing-data upgrade, both from source and from the intended packaged runtime. Check actual permissions and that no application worker races missing tables.

## Native Resources And Process Startup

- PHP stream readability does not prove a native library accepts `phar://`. For Captcha, use the framework component and bundled font; inspect its existing font-path adapter before adding any workaround. Where native APIs require a real path, a bounded, reproducible runtime cache of the identical packaged bytes may be appropriate, subject to the deployment contract. It is not permission to extract all application source, substitute a different font or modify `vendor/` without authorization.
- Test source and binary command construction separately. Any use of `proc_open`/exec must have a non-empty program and correct argument layout for that API; `pcntl_exec` replaces the process and is not a normal function-return restart. Do not add automatic self-exec merely to repair initialization order or banner output.
- Respect the project's external configuration policy: `.env` beside the executable can be intentional. Do not embed real secrets, invent extra master-key files, or assume a source-directory `.env` will be found by the binary.

## Protect General PHP Scripts

Use option 2 in `php index.php interact` for independent PHP files or directories that are not packaged as the main rcmaker application. Let `RC\Cli\EncryptPhp` select `rcmakerbeast-{platform}-{arch}.zip`; do not construct legacy suffix-based names. Verify that protected output executes with the target runtime before deleting or archiving source inputs. The old `scripts/encryptPhp.php` entry is a compatibility fallback that may be removed at any time, not the recommended workflow.

Source protection raises reverse-engineering cost. It does not protect runtime secrets, database credentials, API tokens, decrypted in-memory values, or insecure application behavior.

## Delivery Checklist

- Target OS, libc expectations, CPU architecture and PHP version are explicit.
- Runtime executable and micro SFX names are not confused.
- Build input excludes tests, local secrets, caches and unnecessary development files.
- The packaged binary starts without source tree assumptions.
- Main and bound APP groups listen on documented ports and can be supervised independently.
- Static roots and preload behavior work on the target platform.
- Health, shutdown, logs and restart behavior are verified.
- A clean-host smoke test covers one dynamic route, one static asset, storage access and required external services.

Read `.agents/doc/md/interact.md` first, followed by `.agents/doc/md/download.md` and `.agents/doc/md/install.md`. Read documents under `.agents/doc/md/scripts/` only when maintaining an explicitly requested legacy fallback.
