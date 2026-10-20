# Quality And Performance

## Audit Persistent-Memory State

Before finishing a change, ask:

1. Can this value outlive the current request or job?
2. Is it mutable, user-specific, tenant-specific, connection-specific, or permission-specific?
3. Can another request, coroutine, timer, callback, or worker observe it?
4. Is cleanup guaranteed on success, exception, early return, disconnect, and cancellation?
5. Is process-local storage being mistaken for shared state?

Keep immutable configuration and precomputed metadata long-lived. Keep request-owned state local or in the framework request context, and clear reusable containers deterministically.

## Request Lifecycle Guarantees

- Swoole requests need fresh framework request/response wrappers even when `$fd` repeats.
- Workerman wrapper reuse is safe only while `set()` and `unset()` reset the native request, native response, attributes, and other request-owned caches.
- Do not close over a request object from a timer, deferred callback, queue payload, or long-lived promise.
- Verify lifecycle cleanup with sequential keep-alive requests carrying different headers, cookies, parameters and authenticated identities.

## Protect The Hot Path

Prefer startup-time work for immutable data:

- Parse stable configuration and routes once per worker lifecycle.
- Cache immutable reflection or metadata only with bounded, deterministic keys.
- Avoid per-request directory scans, class-map generation, environment-file parsing and repeated serializer construction.
- Cache logging feature flags at worker startup when configuration is not expected to hot-change.
- Avoid unnecessary request/response copies and conversions.
- Keep logging asynchronous, sampled, or severity-gated where the existing architecture supports it.

Do not optimize by weakening correctness or state isolation. Measure before and after one change at a time.

## Refactor For Framework Reviewability

- Start from actual duplication and callers, not a target class count. Keep ordinary CRUD visibly on AutoForm, non-form operations on SDB and demonstrated gaps on DB.
- Do not wrap each native framework component in another general facade or create Repository/Manager/Service layers solely to forward calls. Small pure helpers and cohesive domain operations have different homes; follow `project-workflow.md`.
- Equivalent UI, public API and worker entry points should call one domain implementation. Authorization and lifecycle can differ without duplicating algorithms or validation rules.
- Remove newly superseded paths after checking callers. Do not accumulate fallback queries, compatibility flags or duplicate bootstrap logic for data compatibility the user did not request; do not delete existing data to simplify a fix without authority.
- For algorithm/library ports, compare the same input, parameters, candidate scope, normalization and captured external responses offline. Preserve thresholds and outcome semantics; changing acceptance rates or disabling guards is not a performance optimization.
- Heuristic audit findings need semantic review. Framework methods named `header`, internal JSON serialization and domain regex are not automatically violations. A clean grep is not evidence of architectural correctness.

## Static Performance

- Use static preload for small, hot, stable assets when memory cost is justified.
- Set preload extensions and time limits deliberately.
- Use precompressed output only when content negotiation and cache headers remain correct.
- Keep `static_only` applications isolated when they should never execute dynamic controllers.
- Recheck memory per worker and startup time after changing preload scope.

## Security Boundaries

- Validate and normalize route, query, body, header, cookie and uploaded-file input.
- Authorize resource access independently of input validity.
- Prevent traversal by resolving paths under an allow-listed root.
- Do not expose stack traces, credentials, tokens, environment values or internal paths in production responses.
- Use constant-time or maintained library primitives for security-sensitive comparisons and cryptography.
- Treat source encryption as code protection, not as a substitute for secret management or authorization.

## Verification Ladder

Project test code must be written and executed in PHP only. This includes unit/integration/API/concurrency tests, fixture generation, diagnostic probes, result comparisons and test HTTP clients/servers. Do not create or run `.py`/`.pyw`, Python/py/pytest/requests or other non-PHP test scripts, even through PHP or shell wrappers. Reuse an installed PHP test runner or write a readable `data/tests/<name>.php`; do not add a second language runtime just for testing.

Run scripts with `php data/tests/<name>.php`; use the already installed PHPUnit/Pest runner when appropriate, without installing a runner for a trivial check. PHP tests may use native PHP HTTP clients or PDO for independent verification against isolated fixtures. This exception is limited to PHP tests and never permits application-side `Medoo::start()` or another database adapter bootstrap call. For integration tests, prefer a normally started rcmaker service or the project's existing PHP test bootstrap. If PHP or a required extension is unavailable, resolve or report that specific gap; do not substitute Python.

Browser tools may operate and inspect the real page for visual/interaction acceptance. They do not authorize adding a separate Python/JavaScript test suite. Shell commands may launch PHP and inspect system state; assertions and test orchestration remain PHP. A developer exception must explicitly cover the test language for the current task; permission for an unusual file path is not such an exception.

Run the smallest applicable layers and expand with risk:

1. `php -l` on changed PHP files.
2. Focused unit or direct test scripts.
3. Route/controller integration with realistic request data.
4. Keep-alive isolation tests across multiple requests.
5. Process ownership tests for main and bound APP groups.
6. Workerman and Swoole checks when shared lifecycle code changes.
7. Packaging smoke test when build or filesystem assumptions change.

For background/file changes, add real worker execution, restart during a batch and finalization, cancellation and usable output/download checks. For UI, operate the routed page (including iframe navigation, repeated selection and slow responses), not just a standalone mockup. Use isolated fixtures or explicitly authorized real targets; never create paid external requests merely to complete a smoke test.

Record which checks actually ran, the environment, observed results and remaining limitations. Mocks, time-shifted fixtures and syntax checks must be identified as such; do not declare production readiness from them alone.

`tests/WorkerAppProcessTest.php` is a useful focused test for APP process group behavior when present.

## Benchmark Fairly

When evaluating RPS or latency:

- Use the same machine, PHP version, event loop, process count, response body, headers and keep-alive behavior.
- Warm both systems, alternate run order, run several samples, and report median plus tail latency.
- Check socket errors, timeouts, CPU saturation, memory, context switches and response correctness.
- Separate framework no-op throughput from routing, middleware, JSON, database and realistic business workloads.
- A higher single no-op RPS result is evidence for that scenario, not proof of universal application performance.
- For batch work, time upload, import, feature computation, database writing, finalization and external calls separately. Compare equal datasets/parameters on equal hardware where possible; distinguish warm-cache from cold-cache results and hardware differences from design defects.
- For slow list filters, measure server query/count/serialization and browser rendering separately. Do not fetch an entire dataset into PHP or JavaScript to sort/filter a paginated list; use supported query/index paths and deterministic ordering with a unique tie-breaker.

## Review Checklist

- No request state leaks across keep-alive requests or coroutines.
- No ambiguous application ownership or shared-port Host routing.
- No new unbounded cache, queue, query, file read, or log volume.
- Failure paths clean up transactions, locks, files and request context.
- PHP tests cover the changed contract and process boundary; no non-PHP test scripts were introduced or executed.
- Performance claims include reproducible commands and error counts.
