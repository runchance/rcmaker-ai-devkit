# Component Builds

[简体中文](md/build-components.md) | English

Full builds remain the default. When an application does not need PDF, Excel or other optional components, omit their bundled code and assets at build time without changing the development tree.

## Choose Components

Run `php index.php interact`, choose **Build Binary**, then select full or custom packaging. In custom mode, enter component numbers separated by commas; `all` selects every component and `none` keeps only the core.

Component settings remain in `config/build.php`. After the first successful build, `config/build.conf` stores the full build options in the source project and is excluded from the PHAR. On the next interactive build, accept the previous options to build immediately or decline to run the wizard again. Cancelling or failing a build preserves the last successfully saved options.

This is a developer build setting, not a deployment `.env` toggle. Omitted components require a rebuild to enable. The builder does not infer business usage from source scans; include indirect calls, background tasks and AutoForm exports in your decision.

## Component Scope

HTTP, routing, application/process groups, static files and preloading, SDB, AutoForm, validation, JWT, cache, sessions, Curl, queues, scheduled tasks and raw PHP views always remain available.

| ID | Optional content |
| --- | --- |
| `pdf` | PDF adapters, engines and fonts |
| `pinyin` | Pinyin adapter and dictionaries |
| `excel` | Spreadsheet readers/writers, including AutoForm Excel export |
| `captcha` | Image/slider captcha and accompanying assets |
| `templates` | Smarty, ThinkPHP and other template adapters; not raw PHP views |
| `mailer` | Mail adapter and bundled PHPMailer |
| `qrcode` | QR/barcode adapters and engine |

Shared dependencies are retained automatically. PDF and QR can share barcode libraries; QR alone does not require the PDF fonts. Additional Composer-installed packages are not removed, even if they duplicate a bundled component.

## Configuration

```php
<?php

return [
    'binary' => [
        'mode' => 'custom',
        'components' => ['captcha', 'qrcode'],
        'keep_cli_tools' => false,
    ],
];
```

Use `mode => 'full'` to retain all current components, regardless of the stored list. Custom mode with an empty list keeps the core. Missing configuration, or legacy configuration without a `binary` section, defaults to full packaging.

Other safely writable fields in `config/build.php` are preserved when interact saves. Dynamic PHP expressions are not rewritten; maintain them manually or explicitly continue with a one-time selection without saving. Reusing `config/build.conf` resolves static application directories and keys from the current project configuration. If that saved build configuration is invalid, the wizard prompts for new choices.

Calling a disabled framework entry reports the missing component and asks for a rebuild. Test real workflows before deployment, not just startup.

## Source-Only Files

All builds omit project-generation templates, initialization/migration tools, the framework's `bin/rcmaker` and its Composer proxies. Build/download/encryption/service-registration/DevKit tools are also omitted by default. Packaged `interact` retains the explicit source-project requirement.

Do not exclude the whole `Cli/` directory: runtime Banner, Windows process management and filesystem helpers are still required. `Project/Platform.php` also remains for PHP version checks. Other packages' binary commands are not removed indiscriminately.

`keep_cli_tools => true` is an advanced compatibility setting for business code directly referencing source CLI classes; it does not enable project building/initialization inside an executable. Normally leave it `false`. Runtime resources, selected fonts and applicable copyright notices are retained.

Ordinary documentation, development manifests, tests, examples, AI skill directories, root `data/`, `runtime/` and customer `.env` are excluded as described in the [interactive tool guide](md/interact.md).

## Size and Runtime Cost

Micro remains the fixed runtime portion. Savings depend on fonts, dictionaries, business dependencies and encryption; there is no universal output size.

Dependency analysis runs only during builds. Retained runtime code is unchanged and there is no per-request component check. Target PHP extensions still come from Micro; selecting components does not install missing PDO drivers.
