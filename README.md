# Laravel Error Tracker

`jasim-k/laravel-error-tracker` automatically captures Laravel exceptions, deduplicates
them with deterministic fingerprints, stores structured error data, and exposes APIs and
Artisan commands that can be consumed by AI agents, MCP servers, Jira integrations and
monitoring systems.

It works out of the box after installation — **no changes to your application's exception
handler are required.**

* Laravel 11 & 12 · PHP 8.2+

## Installation

```bash
composer require jasim-k/laravel-error-tracker

php artisan vendor:publish --tag=laravel-error-tracker-config
php artisan vendor:publish --tag=laravel-error-tracker-migrations

php artisan migrate
```

The package uses Laravel auto-discovery; no further wiring is needed.

## How capture works

During boot the package **decorates** the application's exception handler (via
`$app->extend`) — no changes to your handler are required. Every `Throwable` that reaches
the handler is offered to the capture service *before* delegating to the original handler,
which means even exceptions Laravel suppresses from reporting (HTTP 404/405, validation,
auth, model-not-found) can be force-captured through `always_capture`. The capture service:

1. Checks the **always_capture** list (takes precedence), then the `ShouldNotBeCaptured`
   marker interface, then the **ignore** list.
2. **Normalizes** the message — numeric ids, UUIDs/GUIDs, emails, IPs, timestamps and tokens
   are replaced with placeholders (`Duplicate entry '12345'` → `Duplicate entry '{value}'`).
3. Generates a **fingerprint**: `sha256(exception_class + normalized_message + file + line)`.
   The file path is made **relative to the application base path**, so fingerprints stay
   stable across zero-downtime deploys (whose absolute release paths change each release).
4. **Deduplicates** atomically: an existing fingerprint is bumped with a single
   `occurrences + 1` UPDATE and a fresh `last_seen_at`; a new fingerprint creates a record
   with `first_seen_at`. An insert race against the unique index falls back to the bump.

Capture is fully guarded — a failure inside the tracker never breaks the host request, and
the default Laravel logging still runs.

> Note: exceptions your application catches and handles itself never reach the exception
> handler, so they are not captured. This package captures exceptions that flow through
> Laravel's exception handling system.

## Authorization

The API exposes stack traces, request payloads and user ids, so it is gated by the
`viewErrorTracker` authorization gate. The package ships a safe default — **local
environment only** — so the endpoints are closed in production until you opt in. Override
it in your `AuthServiceProvider`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('viewErrorTracker', fn ($user) => $user?->isAdmin() === true);
```

The gate is enforced by the `Authorize` middleware included in `route.middleware`.

## Configuration

See `config/error-tracker.php`. Highlights:

| Key | Purpose |
| --- | --- |
| `enabled` | Master switch for capture. |
| `capture_trace` / `capture_user` / `capture_request_payload` | What context to record. |
| `redact_keys` | Keys scrubbed from captured payloads. |
| `ignore_exceptions` / `always_capture` | Filtering (always wins). |
| `severity_default` / `severity_map` | Severity assigned per exception class. |
| `api_enabled` / `route` | HTTP API toggle, prefix and middleware (incl. the `Authorize` gate). |
| `limits.message` / `limits.trace` | Max characters stored for message / stack trace. |
| `database.connection` | Connection used to store events. |
| `cleanup.days` / `cleanup.only_processed` | Retention defaults. |

## HTTP API

Routes are mounted under the configured prefix (default `error-tracker`).

| Method | Path | Description |
| --- | --- | --- |
| `GET` | `/error-tracker/unprocessed` | Paginated unprocessed errors (newest first). |
| `GET` | `/error-tracker/errors/{id}` | Full error details. |
| `POST` | `/error-tracker/errors/{id}/processed` | Mark processed; optional `{"jira_ticket_key":"APP-123"}`. |

## Artisan commands

```bash
php artisan error-tracker:list        # list captured errors (--unprocessed, --severity=, --limit=)
php artisan error-tracker:stats       # aggregate stats and top errors
php artisan error-tracker:cleanup     # prune old errors (--days=, --all, --force)
php artisan error-tracker:reprocess   # reopen processed errors ({id} or --all)
```

## Programmatic capture

```php
use JasimK\LaravelErrorTracker\Facades\ErrorTracker;

ErrorTracker::capture($throwable);
```

## Testing

```bash
composer install
vendor/bin/phpunit
```

## Roadmap

* **v1** — capture, fingerprinting, deduplication, API *(this release)*
* **v2** — Jira / Slack / Teams integrations
* **v3** — AI root-cause analysis, suggested fixes, MCP integration
* **v4** — multi-project dashboard, cross-project analytics, regression detection

## License

MIT
