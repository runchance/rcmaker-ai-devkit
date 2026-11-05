# Legacy Project Migration

The unified package is `runchance/rcmaker-php`. Existing `RC\` namespaces, application code and component entry points remain. Migration changes the dependency manifest, not business code or database schemas.

## Prepare

- Use PHP **8.5.12 or newer** for CLI, FPM and packaged runtimes, plus Composer 2.2+.
- Back up code, composer.json, composer.lock, .env, configuration, databases and external data/.
- Test a separate copy with isolated ports, databases, cache prefixes and task/queue resources.
- Read the [upgrade notes](md/upgrade.md) for third-party major versions and security changes; upstream internal APIs are not guaranteed unchanged.

## 1. Obtain the Tool

The old project does not have the new vendor binary. Clone the new framework outside that project, or extract its repository ZIP there:

```shell
git clone https://github.com/runchance/rcmaker-php.git ../rcmaker-php-tools
php ../rcmaker-php-tools/bin/rcmaker help
```

No dependencies need installing in the tool directory. Run subsequent commands from the test copy's root, or pass `--project=/path/to/old-project`. The old application's configuration and Bootstrap are not loaded.

## 2. Preview

```shell
php ../rcmaker-php-tools/bin/rcmaker migrate --dry-run
```

The tool removes `runchance/rcmaker-framework` from require/require-dev, adds `runchance/rcmaker-php` with a stable constraint, and sets the PHP minimum to `>=8.5.12`. Other dependencies, scripts, autoload maps and root fields remain.

An older config.platform.php or hard-coded old vendor path in index.php/windows.php stops migration for manual review. Do not bypass platform requirements.

## 3. Apply

```shell
php ../rcmaker-php-tools/bin/rcmaker migrate
```

Confirm in the terminal, or use `--yes` after preview. Optionally supply `--constraint` for the actual stable release range. Keep the backup ID printed by the tool.

The original manifest and checksums are saved in `data/migration/<backup-id>/`. Ensure this directory is excluded from Git. Entry points, config, .env, databases, composer.lock and vendor remain untouched. Database backup and write coordination are deployment responsibilities.

## 4. Update Dependencies

```shell
composer update --with-all-dependencies
composer check-platform-reqs
```

Allow the Composer plugin if desired. Existing application structure prevents automatic initialization. The old and new frameworks intentionally conflict because they both provide RC APIs.

Before the stable package is on Packagist, use a local path repository only for isolated testing. Do not copy source into the old vendor directory, ignore platform requirements or remove business dependencies just to force resolution.

## 5. Preserve Entry and Settings

The conventional old entry remains supported:

```php
<?php
define('ROOT_PATH', __DIR__);
require_once ROOT_PATH . '/vendor/autoload.php';
```

Use `php index.php start` and `php index.php interact`. Preserve database, Session, JWT keys, proxies, process groups and static settings. Do not overwrite .env with a new example.

Old windows.php, windows.bat and scripts are not deleted. Review custom behavior before removing them. Init is not required; preview it only when intentionally adding missing templates.

## 6. Validate and Deploy

Test responses, uploads, login/permissions, Session/JWT, AutoForm, SDB, transactions, actual drivers, process groups, static preloading, queues and scheduled tasks. Use matching settings for performance comparisons.

Rebuild binaries with interact and test the actual target OS. Static resources follow public_path(); writable persistent data uses phar_path() . '/data'. Data is excluded from default binaries and must not be cleared with runtime cache.

## Rollback

Before resolving dependencies:

```shell
php ../rcmaker-php-tools/bin/rcmaker migrate --rollback=YOUR_BACKUP_ID --dry-run
php ../rcmaker-php-tools/bin/rcmaker migrate --rollback=YOUR_BACKUP_ID
```

Only the manifest is restored. Subsequent edits cause automatic rollback to refuse overwriting them. It does not restore composer.lock, vendor or databases.

After dependencies or production files changed, restore matching original code, composer.json and composer.lock, run composer install and verify the original deployment. Restore external data using your deployment backup procedure.

[中文版](md/migration.md) · [Initialization](md/project-init.en.md)
