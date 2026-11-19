# RCMaker Pear Admin implementation patterns

Read this reference when working in the RCMaker project or a Pear Admin project with comparable shared helpers. Adapt names to the local project; do not copy endpoints or business fields blindly.

## 示例：需要隔离时的独立静态 APP

This configuration is for a console that requires its own port, worker count, restart boundary, or memory budget. It is not required solely because the frontend uses Pear Admin. Smaller projects may keep static pages in the main APP group, following the application's existing layout.

```php
// Inside config/app.php's 'app' array, not at the returned file root.
'admin_console' => [
    'domains' => ['admin.example.com'],
    'bind_process' => 'RC_ADMIN_STATIC',
    'document_root' => 'admin',
    'index_default' => 'index.html',
    'enable_static_file' => true,
    'enable_static_gzip' => true,
    'enable_static_preload' => true,
    'static_preload_extensions' => [
        'html', 'css', 'js', 'json', 'svg', 'ico', 'woff', 'woff2', 'ttf',
    ],
    'static_preload_time_limit' => (float) rcEnv('admin.static_preload_time_limit', 2.0),
    'static_only' => true,
],
```

```php
// config/process.php
'RC_ADMIN_STATIC' => [
    'type' => 'app',
    'listen' => rcEnv('admin.static_listen', 'http://0.0.0.0:8682'),
    'count' => max(1, (int) rcEnv('admin.static_count', 2)),
    'default_app' => 'admin_console',
    'max_request' => max(1, (int) rcEnv('admin.static_max_request', 500000)),
    'memory_limit' => rcEnv('admin.static_memory_limit', '256M'),
],
```

The names, domain, directory and port are examples; preserve local naming and choose an unused internal port. When this separate-group design is selected, check these boundaries:

- `bind_process` exactly matches the `type=app` process-group key;
- the static group does not share the main APP port through `reusePort`;
- `public/admin/index.html` exists for the example `document_root`;
- the reverse proxy preserves `Host` and sends the console domain to the static group's port;
- a stopped or missing `RC_ADMIN_STATIC` makes the bound console unavailable and does not fall back to the main APP group;
- where preload is enabled, selected extensions cover actual shell assets while large media and unused demo files remain disk-served; document any resource-budget exception rather than silently disabling preload;
- startup logs are checked after a full restart. If preload reports `reason=time_limit` before the core set is complete, increase `admin.static_preload_time_limit` or narrow the extension set deliberately.

Linux performs global preload before fork and APP workers inherit it through copy-on-write. Windows cannot fork and preloads according to application/process ownership. If the project remains on the main APP group, use the main group's resource budget and do not add a separate topology without authorization.

The backend API may share the main APP group or use a dedicated API group. Frontend separation does not determine its process topology; endpoint authorization remains server-side. Where the project uses RCMaker JWT, for example:

```php
// Login: issue access and refresh tokens with the admin guard.
return $request->json($request->token('admin')->set([
    'key' => 'admin_' . $adminId,
    'admin_id' => $adminId,
    'admin_name' => $adminName,
]));
```

```php
// Protected endpoint or shared authentication middleware.
$adminId = $request->token('admin')->get('admin_id');
```

Use Bearer mode unless the project has an explicit, established alternative. Configure the `admin` guard in `config/token.php`, retain framework refresh and `AuthException` behavior, and load the framework cache bootstrap required by single-device login. Generate asymmetric signing keys through `php index.php interact`; never put real secrets, tokens or private keys in frontend assets.

## 1. Map actual assets and APIs

Find the console document root in `config/app.php`, then locate its Pear configuration, Layui modules, menu, page scripts, styles and API client. Do not assume a `public/pear/` or `public/admin/` layout.

Distinguish:

| Capability | Ownership |
| --- | --- |
| `layui.form`, `table`, `laypage`, `layer`, installed `dropdown` | Installed Layui version; inspect its supported API |
| Shell, tabs, navigation, theme | Installed Pear scaffold and local configuration |
| API envelope, token refresh coordination, shared dialog helpers, `RC`/`RCUI` if present | Project-owned code, not guaranteed framework exports |
| Resource authorization, validation, database and task state | RCMaker backend; never replace with frontend-only checks |

Reuse helpers only after checking definitions and callers. Where none exists, a simple native component call is preferable to inventing a helper platform. Shared abstractions require actual repeated use.

## 2. Control events have one owner

A Layui-rendered select uses `lay-filter` and `form.on('select(...)')`. Checkbox/radio selection likewise follows the framework event instead of competing native and skin click handlers.

Integration example (the page owns `selectedIds`; this is not a new Pear API):

```js
const selectedIds = new Set();

form.on('checkbox(recordChoice)', function (event) {
    const id = String(event.value);
    if (event.elem.checked) {
        selectedIds.add(id);
    } else {
        selectedIds.delete(id);
    }
    document.querySelector('#selectedCount').textContent = String(selectedIds.size);
});
```

- Render controls after inserting markup/options, using the installed version's scoped form render when available.
- Use a stable record identifier, not row position; synchronize select-all, partial selection and clear selection through the same state.
- Bind once per page lifecycle. Reopening a form must not stack handlers or carry another record's state.
- Test repeated select/unselect/select and click both label and checkbox; verify DOM state, selected count and outgoing payload agree.
- If native validation complains an invalid control cannot be focused, inspect Layui-hidden required inputs. Use Layui validation with visible feedback; never remove the backend validation to make the submit button work.

A compact toolbar uses real framework classes, with spacing supplied by the existing page stylesheet:

```html
<div class="record-bulk-tools" aria-label="批量操作">
    <span>已选 <strong id="selectedCount">0</strong> 条</span>
    <button type="button" class="layui-btn layui-btn-primary layui-btn-sm">
        取消选择
    </button>
    <button type="button" class="layui-btn layui-btn-sm">
        <i class="layui-icon layui-icon-ok"></i>批量操作
    </button>
</div>
```

```css
/* Page-local example; prefer equivalent existing design tokens/classes. */
.record-bulk-tools {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
}
.record-bulk-tools .layui-btn + .layui-btn {
    margin-left: 0;
}
```

Wire the clear/action buttons to existing page state and API contracts; markup alone is not a completed feature. Use semantic action styles and disable invalid submissions, not all interactions during a poll.

## 3. Separate polling from user interaction

Keep query inputs, request sequence, row data, selection and pending mutations as explicit local state.

1. Manual filter/query/pagination starts immediately; only polling may defer its own update.
2. Capture a query generation/sequence. Only the current query may commit rows, counts and pager.
3. A mutation invalidates or reconciles older snapshots so a late poll cannot undo a saved edit.
4. Patch changed summaries/rows; do not regenerate an editable form or entire page on each tick.
5. Pause/dispose timers when the view is hidden/closed, permit only one active poll, and back off failures.
6. Fetch current catalog/task choices when opening an operation that depends on newly created data; do not rely indefinitely on the initial page snapshot.

Read-only polling should not accidentally count as meaningful user activity in retention policies. The backend owns that policy; the UI should not invent activity semantics.

## 4. Scroll and popover boundaries

- The normal Pear shell hosts a non-scrolling frame area and a scrolling iframe document; inspect actual ancestors rather than assuming `window` owns scrolling.
- For manual pagination, wait for row rendering, then reveal the list heading in the actual scroll container. If the shell is cross-origin, use the established parent messaging protocol; do not assume direct parent DOM access.
- Background updates and inline edits preserve the current scroll position. Do not globally force every navigation to scroll to top.
- Let Layui center modal dialogs and bound their content height. Anchored dropdowns are different: their trigger position and viewport space determine placement.
- Use existing dropdown capabilities first. Rich option lists may need a wider panel, two columns on wide screens and a bounded internal scroll area. Short/narrow viewports must still expose every option and a close path.
- Scope overflow/line-height styles to content cells. A two-line name or button must not inherit a fixed single-line clip or an unwanted table ellipsis.

## 5. Bulk and inline edits

Use the established API client and backend operation, not per-row ad hoc fetch/auth code.

- Declare whether selection is current-page or cross-page. Clear or explicitly preserve it on page/filter changes; never silently operate on invisible stale IDs.
- A bounded bulk endpoint checks every target's ownership and reports the chosen atomic/partial-success contract.
- Reflect pending state immediately; apply confirmed results only to affected rows and counts.
- Optimistic updates are suitable only where rollback is safe. On failure, restore prior state and show a useful retry/conflict action.
- Don't reload the full task detail or rerender the whole table for each small selection; measure server, network and render time separately.

## 6. Diagnose before adding UI wrappers

| Symptom | Check first | Fix within existing components |
| --- | --- | --- |
| Choice works only once | Duplicate native/skin handlers, stale checked state | One event owner and controlled render lifecycle |
| Filter waits for polling | Native `change` on rendered select or shared poll guard | Framework select event, independent manual request |
| Page shows old data after a change | Late poll, cached choices, old static preload | Sequence/reconcile requests, refresh dependencies, verify served asset |
| Pagination remains at bottom | Wrong scroll owner, render timing | Reveal actual list heading after manual pagination |
| Menu extends below viewport | Anchoring, ancestor clip, unbounded height | Component placement, responsive width and internal scroll |
| Names/buttons clipped or extra ellipsis | Global table line-height/overflow | Scoped content/operation cell styles |
| Task finishes but badge/list does not | UI reading different or stale state | Shared state contract and terminal reconciliation |
| API starts returning 429 while idle | Multiple hidden iframe timers | Lifecycle cleanup and bounded polling, not removal of all rate limits |

Validate in the routed console, including a short viewport and slow/error responses. A DOM element's presence or a screenshot of one successful click is not sufficient.
