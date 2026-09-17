# Pear Admin product acceptance checklist

## RCMaker architecture

Apply these architecture defaults to new consoles or an authorized deployment redesign. For maintenance of an existing page, preserve the established architecture/authentication and report inherited risks separately; do not expand a UI fix into a platform migration. A documented resource-budget exception to static preload is allowed by the development Skill.

- A new console static application is bound to a dedicated `type=app` process group, not the main APP group.
- The static process group has a distinct internal port, process count, restart boundary and memory limit; `reusePort` is not used to share the main APP port.
- Static files, gzip and preload follow the new-console baseline or a documented resource-budget exception; when preload is enabled, the selected core set is not silently skipped by the time limit.
- Protected management APIs use the RCMaker JWT Token component and the intended guard, normally `admin`; signing, validation, refresh and single-device state are not reimplemented.
- The shared frontend API client owns Bearer headers, refresh locking, normalized errors and one top-level expiry redirect.

Use this checklist after implementation or when reviewing an existing page. Test observable behavior, not only source-code patterns.

## 1. Navigation and page shell

- The menu opens the intended iframe route without a 404, blank page, or unknown application.
- The page header, title, subtitle, icon, and primary actions follow the same hierarchy as sibling pages.
- The iframe fills the routed content area and does not create a baseline gap.
- Normal content uses the iframe document's vertical scrollbar; the outer shell does not add a second scrollbar.
- Returning to the page does not leave stale overlays, duplicate event handlers, or duplicate polling timers.
- The page uses the available console width without an unexplained global fixed-width wrapper; menus, disclosure arrows and icons align with text in both collapsed and expanded states.

## 2. Lists

Test with 0, 1, one full page, and multiple pages of records.

- Empty state explains that no matching data exists.
- Keyword search is debounced and resets to page 1.
- Every filter resets to page 1 and updates immediately.
- Reset restores defaults immediately and re-renders Layui controls.
- Count and pagination match the current server result.
- Necessary columns remain readable at common widths; related columns are combined before horizontal scrolling is introduced.
- Operations remain reachable and do not wrap outside the row.
- Long names, identifiers, and descriptions wrap or truncate with a reachable detail view.
- Manual pagination reveals the list heading inside the actual iframe/scroll owner; polling does not move the user to the top.
- Open a long choice list near the bottom and side of a short viewport. All options remain reachable without dragging the whole page; verify wide and single-column layouts where used.
- Bulk controls have spacing, framework-styled clear selection, accurate count, explicit scope and sensible disabled/pending states. Test none, some, all, clear, page change and filter change.
- Bulk/inline edits reconcile rows and counts after success and roll back or explain partial/conflict errors. Test rapid repeated clicks and another update arriving concurrently.

## 3. Layers and forms

Test at desktop widths around 1920, 1366, 1024, and 768 pixels, and viewport heights around 900, 768, and 600 pixels.

- The layer is centered by Layui and remains within the viewport.
- Content-heavy forms use enough width to avoid an unnecessarily long vertical form.
- At short heights, the content area scrolls and the footer actions remain reachable.
- The close icon, cancel button, shade-close behavior, and successful submit all settle the interaction correctly.
- Labels and inputs align; labels do not split into single-character vertical stacks.
- Dynamic selects, radios, and checkboxes render correctly after content injection.
- Each checkbox can be selected, cleared and selected again via both label and control, including after reopening the layer. Verify one submission/event, not duplicate native and Layui handlers.
- No required native input hidden by Layui blocks submit with an unfocusable-control error; visible validation and backend validation both work.
- Required fields, ranges, lengths, and file constraints provide useful immediate feedback.
- The server still rejects invalid or unauthorized submissions.
- Destructive actions show the exact target, consequences, and required reason in a Pear/Layui layer.

## 4. Immediate interaction versus polling

- Change each Layui select and confirm the network request starts immediately, not at the next polling interval.
- Start a slow poll, then change a filter; the late poll must not overwrite the new result.
- Create or update a task and confirm its state can advance without manual refresh.
- Switch between current and archived records; each view should update immediately.
- While automatic following is enabled, select and copy text; the selection must remain stable.
- Type in search or a form, open a dropdown, scroll, and read a layer; automatic commits must pause without disabling manual actions.
- Leave the page idle and confirm automatic following resumes.
- Close/hide/reopen tabs and task layers; verify polling lifecycle, rate and no duplicated timers. Check multiple tabs together, not just each in isolation.
- Complete an asynchronous deletion, generation or task: row removal, available action choices, task tips and summaries settle without a whole-page refresh.
- Skipped stages and future scheduled work are not mislabeled as successfully executed or currently stuck work.

## 5. Visual consistency

- Page title, section title, body, metadata, caption, and metric values use the shared semantic type scale.
- Primary, secondary, warning, and destructive buttons have distinct, readable states.
- Button icons and text have sufficient contrast; avoid colored backgrounds with muted gray labels.
- Cards use consistent border, radius, shadow, and spacing.
- Success, warning, failure, and neutral statuses use stable semantic colors.
- The page does not invent a new icon family, font scale, or button style without a product-level reason.
- Narrow-screen layout becomes one column where necessary and does not hide controls.
- Buttons are not browser-default controls mixed among Pear components. Selection counts, labels and actions have visible gaps at both normal and narrow widths.

## 6. Human-readable data

- The default view explains business meaning without requiring knowledge of internal state codes.
- Technical identifiers remain copyable and available as secondary evidence.
- Logs are presented as columns, timelines, or structured fields rather than a wall of JSON.
- Deep structured input uses stacked labels and values; text never overlaps.
- Dates, durations, units, money, percentages, and counts are formatted consistently.
- Sensitive values are masked or omitted and are never written into UI logs.
- Empty and blocked states explain the missing prerequisite and offer a working next step. An ordinary user need not understand internal process/data terminology to continue.
- Counts, filters, detail views and exports use the same status definitions; combined totals do not accidentally add overlapping categories.

## 7. Authentication, errors, and safety

- Expired credentials trigger one top-level redirect to login after refresh fails.
- Multiple iframe requests do not create a redirect loop or repeated expiry messages.
- API errors use a clear product message and preserve a trace identifier when available.
- Loading indicators close on success and failure.
- Double-clicking or retrying an operation does not create duplicate records when the backend provides idempotency.
- Untrusted values are escaped before HTML insertion.
- Development ports, API hosts, secrets, and credentials are not embedded in page scripts.

## 8. Automated checks

Static checks are useful for the following conventions, but do not prove behavior:

- the select has the required `lay-filter` and the script binds the matching `form.on` event;
- no browser-native blocking dialogs exist;
- no global Layui renderer monkey-patch exists;
- live-follow configuration has a real refresh button and a local commit guard;
- responsive layer helpers and wide-form presets are used for long content;
- iframe/list CSS does not reintroduce fixed inner vertical scrolling;
- syntax checks and relevant UI regression suites pass.

Also verify the development server is actually serving the changed HTML, JavaScript, and CSS. A correct source file does not prove an already-open iframe has loaded it; reload the iframe or reopen its tab before live acceptance.

Run the interaction checks above in the real routed page when browser access is available and authorized. Otherwise state exactly which UI checks remain unverified; do not label a source-pattern test as visual acceptance. Backend mutation and paid/destructive tests still require their own scoped authority.
