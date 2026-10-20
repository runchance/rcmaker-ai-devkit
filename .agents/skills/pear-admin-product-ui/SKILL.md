---
name: pear-admin-product-ui
description: Build, initialize, refactor, review, and troubleshoot product-grade Pear Admin and Layui management interfaces, including iframe layout, responsive layers, forms, tables, filters, controlled choices, live updates, and RCMaker integration. Use for Pear Admin UI work and by default when creating an RCMaker management or operations console without a user-specified or established frontend framework; do not activate for backend-only tasks.
---

# Pear Admin Product UI

Produce management interfaces that are immediately understandable, visually coherent, responsive, and safe to operate. Treat Pear Admin and Layui as the UI framework; extend existing shared components before adding page-specific substitutes.

## Scope

Use this skill when the task involves one or more of:

- Pear Admin routed pages or iframe subpages;
- Layui tables, forms, tabs, layers, upload controls, pagination, or events;
- management-console visual consistency and interaction quality;
- dialogs that overflow, cannot close, are too narrow, or sit outside the viewport;
- filters that update late, polling that disrupts interaction, or request races;
- project-owned console helpers for API access, JWT expiry, and shared design tokens, when actually present.

This skill does not itself authorize backend, database, permission, or production changes. When UI correctness requires an API change, state the contract needed and keep the change within the user's authorized scope.

## Default selection and template bootstrap

Use Pear Admin as the default frontend only when all of the following are true:

- the user is creating a management console, admin panel, operations console, internal workbench, or comparable back-office interface;
- the user has not named a frontend framework or UI system;
- the project does not already have an established frontend framework that should be preserved.

An explicit user choice such as Vue, React, another admin template, or an existing project convention always takes precedence. Do not use Pear Admin for public websites, marketing pages, mobile applications, or backend-only work merely because the project uses RCMaker.

When a qualifying console has no existing Pear Admin scaffold:

1. Download [pear-admin-main.zip](https://rcmaker.runchance.com/download/pear-admin-main.zip) from the exact URL shown here. Do not guess mirrors or substitute a different Pear Admin release.
2. Save the archive under the project's AI workspace, normally `data/generated/pear-admin/pear-admin-main.zip`; never place downloads in the repository root, `.tmp/`, `tools/`, `scripts/` or `vendor/`. Resolve the workspace from `phar_path() . '/data'` when application code needs the path.
3. Validate that the response is a readable ZIP, inspect its top-level layout, and reject absolute paths or `..` traversal entries before extraction.
4. Extract into a staging subdirectory under `data/generated/pear-admin/` first. Compare the scaffold with the current `public/`, `view/`, route, menu, asset, and authentication conventions before copying files.
5. Preserve existing files and user changes. Do not unpack blindly over an existing console; reuse its Pear/Layui assets and shared helpers, or present the actual conflicts before replacement.
6. Remove staging artifacts after successful integration unless the project intentionally keeps a download cache.

The download is workspace provisioning, not an application HTTP implementation. It does not permit production code to use shell downloads, native cURL, or a new HTTP client; RCMaker application requests must still use framework `curl()` / `curl(true)`. Retry the template download at most once for a transient transport failure, then report the failing URL and stop rather than silently switching sources.

For a new RCMaker console, use the downloaded package as the UI foundation instead of recreating its shell, navigation, Layui integration, icons, responsive layers, or shared controls. The template supplies frontend structure only: APIs, input validation, CRUD, database access, cache, Session, Token, Queue, and outbound HTTP must continue to use the `rcmaker-development` Skill and RCMaker components.

Every newly created RCMaker console frontend must be a static application bound through `bind_process` to its own `type=app` process group. Do not leave it in the main APP group and do not share the main APP group's internal port through `reusePort`. Give the static group its own listen port, process count, restart boundary and memory limit, then route the public console domain to that port through the reverse proxy.

For a new console, explicitly enable `enable_static_file`, `enable_static_preload`, and `enable_static_gzip`; set `static_only` for the normal separated console frontend. Preload the shell and frequently used HTML, CSS, JavaScript, JSON, icons and font assets. Keep large media and unused template demos out of the preload set. Size `static_preload_time_limit` from the staged asset set and verify startup logs: a time-limit stop before the selected core assets are loaded is incomplete configuration, not a successful preload. A documented memory or high-mutation constraint may justify bounded or disabled preload, as allowed by `rcmaker-development`. Read [references/rcmaker-patterns.md](references/rcmaker-patterns.md) for the configuration baseline.

These architecture defaults apply to new consoles or an explicitly requested deployment redesign. Maintaining an existing page does not authorize moving its process group, replacing its established authentication or changing production configuration. Report relevant inherited architecture risks separately and keep the requested UI change scoped.

## Start by understanding the existing surface

Before editing:

1. Apply the default-selection and template-bootstrap rules above; download the scaffold only when the qualifying project does not already contain it.
2. Inspect the routed page, its page script, page stylesheet, and shared Pear/Layui helpers.
3. Determine whether the route is a full document, an iframe page, or an injected fragment. Do not add a second document shell to a fragment.
4. Find existing shared abstractions for API access, layers, tables, authentication, pagination, styling, and live refresh.
5. Preserve the established menu, asset-loading, identity, and route conventions.
6. Check the current Git/worktree state and avoid unrelated changes when the environment supports version control.

In an RCMaker project, read [references/rcmaker-patterns.md](references/rcmaker-patterns.md) before implementation. For review or final QA, read [references/acceptance-checklist.md](references/acceptance-checklist.md).

For RCMaker work, read and maintain the shared root `./PROJECT_CONTEXT.md` under [the development Skill's handoff rules](../rcmaker-development/references/project-context.md). Record relevant UI routes/assets, API contracts, actual page verification and pending work at milestones and before handoff; do not create a separate UI context file.

Project tests, API smoke checks, fixtures and diagnostic scripts must be written and run in PHP only. Do not use Python/py/pytest/requests, Python HTTP servers or another non-PHP test suite, including through a PHP/shell wrapper. Browser tools may inspect and operate the live routed UI. Backend database bootstrap remains framework-owned: configure the owning process bootstrap, never call `Medoo::start()` / `Think::start()` / `Laravel::start()` or aliases from models or other application code.

`RC`, `RCUI`, `rc-*` CSS and any sample asset paths are not guaranteed RCMaker/Pear APIs. Locate the actual installed assets and helper implementations; if absent, use the installed Layui/Pear components directly. Do not recreate a large helper library just to make an example compile. Frontend source belongs in the existing `public/` or `view/` structure, not a new root-level application directory.

## Core product rules

### Framework ownership

- Use Pear Admin and Layui components for forms, tables, pagination, tabs, layers, uploads, and menus.
- Prefer the project's shared UI helper over direct `layer.open()` duplication.
- Never use browser `prompt`, `alert`, or `confirm` for product operations.
- Never globally monkey-patch `layui.table.render`, Layui events, or another shared framework method to solve one page's problem.
- Keep page state local and bounded. A shared helper may be extended only when the behavior is genuinely reusable.

### One vertical scroll owner

- The route shell should not vertically scroll an iframe page.
- The iframe document should own normal page scrolling.
- Tables and list cards should grow naturally with the current page of rows; avoid fixed table-body heights.
- A dialog may scroll its content region, but should not create nested scrollbars inside multiple descendants.
- Preserve horizontal table scrolling only when essential columns genuinely cannot fit. First combine related fields and remove wasteful widths.

### Responsive layers

- Let Layui own layer centering and positioning. Do not calculate `top` offsets or continually reposition a layer.
- Constrain maximum height to the current viewport and keep title, content, and footer reachable.
- Choose width from content complexity, not one global size: normal form, detail, and wide content need different presets.
- Prefer a wider two-column form for many short fields; return to one column on narrow screens.
- Every actionable layer needs the standard close icon and an explicit cancel path where appropriate.
- Do not hide an overflowing form below the iframe viewport. The content region must scroll while the action footer remains reachable.

### Forms and controlled choices

- If a value comes from a platform catalog or enum, use select, radio, checkbox, searchable selection, or a choice grid. Do not ask operators to type codes or delimiter lists.
- Keep free text for names, descriptions, reasons, and genuinely open-ended requirements.
- Use clear labels, help text, units, valid ranges, and safe defaults. Keep labels on one line when space permits.
- Use browser validity only as immediate feedback; server validation remains authoritative.
- Layui may hide native controls. Do not leave native `required` validation blocking submission on an unfocusable hidden select; use the framework's validation path and visible field feedback without disabling server validation.
- After dynamically inserting Layui controls, call the appropriate `form.render()`.
- A Layui-rendered `<select>` must use `lay-filter` plus `form.on('select(filter)')` when an immediate action is required. Do not rely on native `change` for a control Layui has taken over.
- Checkboxes/radios also have one event owner. Do not toggle both the native property and generated skin from competing handlers. Test select → unselect → select after dynamic rendering; a first successful click is insufficient.
- Large user/resource catalogs need server-side search and bounded results, not thousands of `<option>` entries.

### Lists and tables

- A management list normally needs keyword search, relevant filters, reset, count, pagination, loading, empty state, and a stable operation entry.
- Search/filter changes reset to page 1 and query immediately.
- Keep raw status codes, hashes, schema names, and IDs secondary; lead with human business language.
- Combine tightly related data into readable two-line cells before adding columns.
- Put multiple row operations behind a Pear/Layui action menu when buttons would wrap, clip, or dominate the row.
- Never hide operations behind `overflow: hidden` without another reachable entry.
- Treat static cells, operation cells and popovers differently: do not apply text ellipsis or fixed one-line heights to action controls and intended two-line content. A stray ellipsis beside an intact button is not a valid overflow menu.
- After user pagination, scroll the list heading into view in the actual routed/iframe scroll owner once the new page renders. Polling and inline updates must not force that jump.
- Batch selection needs a dedicated, spaced toolbar with selected count, framework-styled clear button, semantic actions and an explicit selection scope. Prefer one bounded bulk API, with per-resource authorization and clear partial/conflict results, over one request per checkbox.
- Escape all untrusted values before inserting HTML.

### Anchored choices and immediate feedback

- Use the installed dropdown/layer capability, not a hidden overflow menu users must reach by scrolling the entire page. Measure the current iframe viewport; allow bounded internal scrolling, adequate width, and upward placement when needed. Wider/two-column options can suit rich choices on desktop, with a single-column fallback.
- The modal centering rule above does not mean an anchored menu must stay below its trigger. Reuse a supported positioning helper; any necessary adapter stays local and does not patch Layui globally.
- Show pending feedback immediately, prevent duplicate submissions, and update only affected rows. Safe reversible edits may be optimistic with rollback/version conflict handling; do not optimistically claim deletion, payment or other irreversible work has succeeded.

### Live updates and request races

- Manual refresh, filter changes, archive switches, and tab switches must run immediately and independently of polling.
- Automatic refresh may defer only its own view commit while the user is selecting text, typing, scrolling, using a dropdown, or reading a layer.
- Never let an automatic-refresh guard suppress a manual query.
- Give overlapping list requests a monotonic request sequence or cancellation policy; only the newest relevant request may commit.
- When a filter changes during an in-flight poll, the late poll must not overwrite the new result.
- Do not replace the whole view while the user is copying text or interacting with a form.
- Poll task progress and summaries, not the whole editable form. Preserve selections, focus, scroll and unsaved values; refresh open task-detail layers as well as top-level badges.
- Allow at most one relevant poll in flight, back off errors, pause hidden/destroyed views and dispose timers/listeners. Account for multiple iframe tabs so background requests do not exhaust login/API rate limits.
- When an asynchronous delete/export/task finishes, reconcile list rows, counts and available choices without requiring a full-page refresh. Show scheduled, skipped and failed states honestly rather than converting all terminal events into success.

### Visual language

- Reuse the product's design tokens for typography, spacing, color, radius, and shadow.
- Use a small semantic type scale. Avoid arbitrary local font sizes that compete with page titles or body text.
- Give primary, secondary, warning, and destructive actions distinct but restrained appearances.
- Use framework icons consistently; do not mix unrelated icon systems without a product-level reason.
- Status colors must carry stable meaning: success/active, warning/pending, danger/failed, and neutral/inactive.
- Prefer structured fields, timelines, and key-value groups over raw JSON as the primary interface. Raw payloads belong in an optional technical/audit view.
- Let the console page use its available width; limit individual reading/form regions only for a reason. Use shared gaps, aligned labels/icons and restrained density; do not place a native unstyled button among Pear controls.

### User guidance without new business assumptions

- Separate operator detail from ordinary-user guidance even when both share one login shell. Empty states name the missing prerequisite and offer a working next-step action.
- A primary action is available only when its actual prerequisites are met. If unavailable, explain how to resolve it in context; a toast alone is not a complete recovery path.
- Treat UI text, filters, aggregates and exports as representations of the same backend contract. Do not independently reinterpret statuses or count overlapping categories as additive totals.

### Authentication and API behavior

- A new RCMaker management backend uses the framework JWT Token component by default, normally the `admin` guard with Bearer authentication. Do not invent a custom JWT implementation, token format, signature routine, refresh mechanism or login-state cache.
- Issue tokens with `$req->token('admin')->set(...)`; validate protected requests through `$req->token('admin')->get()` or framework middleware; refresh with `reSet()` and handle `RC\Exception\AuthException` through the established API error path.
- Configure secrets, algorithms, expiry, refresh and single-device behavior in `config/token.php`. Replace development secrets before production; use `php index.php interact` to generate signing keys when an asymmetric algorithm is selected.
- Reuse the console's shared API client for the Authorization header, refresh locking and top-level login redirect. Do not implement token handling independently in each iframe page.
- Reuse the project's API client, authentication refresh, error normalization, and top-level login redirect.
- An expired iframe must redirect the top-level console once; it should not leave multiple pages showing raw `UNAUTHORIZED` responses.
- Do not hard-code development hosts, ports, protocols, credentials, or API keys into page scripts.
- Keep API and static-app responsibilities separate when the application architecture separates them.

## Implementation workflow

1. Classify the page as list, detail, workbench, long form, log/monitor, or mixed dashboard.
2. Reuse the nearest existing page pattern and shared helpers.
3. Define state, query inputs, request ownership, and render boundaries before wiring events.
4. Implement framework-native controls and immediate user-triggered behavior.
5. Add responsive behavior using shared tokens and the smallest necessary page stylesheet.
6. Add a regression test for the failure mode, not merely the desired wording.
7. Verify served assets and the live routed page after reloading the iframe.
8. Test normal, empty, long-content, slow-response, error, and narrow/short viewport states.

## Stop conditions

Do not declare completion if any of these remain:

- a filter only updates on the next poll;
- a dialog action or close control is outside the viewport;
- the page and an inner list both show vertical scrollbars without necessity;
- an operation menu is clipped or unreachable;
- automatic refresh interrupts copy, input, dropdown, layer, or scroll interaction;
- a catalog-backed field still requires typing an internal code;
- raw JSON or internal state codes are the main user-facing representation;
- a newly created console violates the dedicated APP-group/port baseline;
- preload configured by this change omits the selected core set or stops early without an explained resource-budget tradeoff;
- newly implemented authentication bypasses the RCMaker Token component without an explicit established alternative;
- the implementation bypasses an existing shared Pear/Layui/RCMaker capability.
