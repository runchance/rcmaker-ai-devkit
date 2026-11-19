# Project Initialization

`runchance/rcmaker-php` maintains the runtime, templates and delivery tools together. Generated application files belong to your project and are not automatically overwritten by framework updates.

Requires PHP **8.5.12 or newer** and Composer 2.2+. Existing installations should follow [Legacy Migration](md/migration.en.md) instead of initializing over their old application.

## New Project

```shell
mkdir my-app
cd my-app
composer require runchance/rcmaker-php
php index.php start
```

Allow the Composer plugin, then confirm the proposed files. Open `http://127.0.0.1:8680/`. Defaults use bundled Medoo, SQLite, file cache and file sessions; enable `pdo_sqlite`. No external database or Redis is required.

On Windows, initialization also creates `windows.bat`, a double-click wrapper for `php index.php start`. It prefers a project-local php.exe, otherwise PHP from PATH. Linux/macOS do not generate it. Existing launchers are kept.

The generated `.env` contains only the debug setting, a loopback listening address, and a single process by default. Keep the generated option names rather than rewriting them manually. Missing options use the PHP configuration defaults: SQLite, file cache and file sessions, without external services. `.env.example` remains the complete reference; copy individual settings as needed rather than the entire example. Banner, route, middleware and process settings remain in their PHP configuration files.

## Manual Initialization

If plugins are disabled or initialization was skipped:

```shell
php vendor/bin/rcmaker init --dry-run
php vendor/bin/rcmaker init
composer dump-autoload
php index.php start
```

Preview is read-only. Writes require terminal confirmation or explicit `--yes`. The tool does not start workers, run application Bootstrap classes or connect to databases. The automatic first-install path updates Composer's in-memory application autoload map before it is dumped.

## File Ownership

| Content | Behavior |
| --- | --- |
| Entry, apps and config | Create missing files; preserve existing files |
| windows.bat | Generate on Windows; preserve existing launchers |
| .env.example | Complete reference; preserve existing examples and merge new options explicitly |
| Existing `.env` | Do not read or replace it |
| Missing `.env` | Create from the packaged minimal template, not the full example |
| `composer.json` | Merge missing framework and namespace entries; retain other fields |
| Databases and `data/` | Never migrate or clear them during init |
| Framework under vendor | Managed by Composer |

Repeated init fills missing templates, so it is not a configuration upgrade tool. Preview first if you deliberately removed configuration. Conflicting namespaces, links and invalid destinations cause explicit errors. Ordinary updates and autoload dumps do not regenerate an application.

## Automated Installation

Plugin permission and generation permission are separate. Explicit opt-in:

```json
{
  "config": {"allow-plugins": {"runchance/rcmaker-php": true}},
  "extra": {"rcmaker": {"initialize": true}}
}
```

Merge these fields with the existing manifest. `initialize: false` disables generation. Without this setting, only interactive first installations offer initialization. `--no-plugins` disables the plugin regardless of RCMAKER settings; use the manual command instead.

## Other Locations

```shell
php /path/to/rcmaker-php/bin/rcmaker init --project=/path/to/my-app --dry-run
```

This tool works before index.php or application autoload exists. Relative in-project vendor directories are supported; absolute/out-of-project vendor directories need a manually maintained entry. Custom Composer manifest filenames are not auto-initialized.

Before publication, use a local Composer path repository in an isolated project. Do not copy test repositories into production or ignore PHP requirements.

[中文版](md/project-init.md) · [Migration](md/migration.en.md)
