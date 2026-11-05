# Windows Workers

[简体中文](md/windows.md)

Start with `php index.php start`. Windows uses independent PHP processes and native shared listening sockets, without fork or an HTTP proxy. Linux continues to use native Workerman fork behavior.

Set `windows_count` independently for the main group in `config/worker.php`, and for each custom group in `config/process.php`:

```php
'RC_APP_API' => [
    'type' => 'app',
    'listen' => 'http://127.0.0.1:8681',
    'count' => 4,         // Linux
    'windows_count' => rcEnv('process.api_windows_count', 1), // Windows
],
```

The main group's default config uses `rcEnv('workerman.windows_count', 1)`. Set `windows_count = 2` under `[workerman]` in `.env` for two main replicas. For the custom example, set `api_windows_count = 2` under `[process]`. Custom environment names come from explicit config calls, not automatic group-name inference. Both replicas accept connections on the group's port; IDs are `0` and `1`. Application binding still uses `bind_process => RC_APP_API`.

**Backward compatibility:** missing `windows_count` means one Windows replica per group. Linux `count` is not reused implicitly. Custom groups do not inherit the main group's `windows_count`. Listening groups with multiple replicas require ext-sockets and the Windows WSAPROTOCOL_INFO export/import/release functions. A missing capability is an explicit startup error. Non-listening background workers do not need socket sharing. The file monitor must have one replica.

From the corresponding project directory:

```shell
php index.php status
php index.php reload RC_APP_API
php index.php reload main
php index.php reload
php index.php stop
```

Named reload replaces only that group's children using its current definition. `main` selects the main APP; a custom group literally named `main` is addressed as `process:main`. Full reload rereads process definitions, ports and replica counts; use it after changing topology. Stop always applies to the whole project and rejects a group argument. Full reload can briefly interrupt connections; it is not a zero-downtime deployment protocol. Linux reload semantics remain unchanged.

Named reload checks listener, protocol, SSL/context and replica count first. A changed definition is rejected before stopping workers; use full reload rather than attaching new configuration to an old shared socket.

Stop the project before changing `runtime_path`: local control state belongs to that directory, so a command using a new directory cannot control the old instance.

Do not delete live locks/control files under `runtime/windows/`. Cache cleanup must target cache directories; stop the project before clearing the entire runtime directory.

A crashed replica is replaced independently. Repeated failures pause that replica's automatic restart and are logged to `runtime/logs/windows-supervisor.log`. Shutdown drains owned children before a bounded forced termination; it does not enumerate or kill other PHP projects.

PHP objects, database connections and static variables are not shared between replicas. Use framework Cache, Session, Redis or database components for shared state. Each Windows replica preloads its own bound static applications; memory increases with replica count. Linux still preloads before fork and inherits through copy-on-write.

Windows does not emulate Linux users, signals, daemonization or OS resource quotas. Validate the intended production topology on Linux.
