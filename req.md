# Build `jasim-k/laravel-error-tracker`

## Objective

Build a production-ready Laravel package named `jasim-k/laravel-error-tracker`.

The package should automatically capture Laravel exceptions, deduplicate them using fingerprints, store them in a database, and expose APIs that can be consumed by AI agents, MCP servers, Jira integrations, and monitoring systems.

The package should work out-of-the-box after installation without requiring modifications to application exception handlers.

---

# Package Information

Package Name:

```text
jasim-k/laravel-error-tracker
```

Namespace:

```php
JasimK\LaravelErrorTracker
```

Supported Versions:

* Laravel 11
* Laravel 12
* PHP 8.2+

---

# Installation Experience

The following should be sufficient to enable the package:

```bash
composer require jasim-k/laravel-error-tracker

php artisan vendor:publish --tag=laravel-error-tracker-config

php artisan vendor:publish --tag=laravel-error-tracker-migrations

php artisan migrate
```

No additional application code changes should be required.

The package should use Laravel package auto-discovery.

---

# Exception Capture

The package must automatically capture all exceptions that flow through Laravel's exception handling system.

Capture all `Throwable` instances.

Examples include:

* Exception
* RuntimeException
* ErrorException
* PDOException
* Illuminate\Database\QueryException
* Illuminate\Validation\ValidationException
* Illuminate\Auth\AuthenticationException
* Illuminate\Auth\Access\AuthorizationException
* Illuminate\Database\Eloquent\ModelNotFoundException
* Symfony\Component\HttpKernel\Exception\NotFoundHttpException
* Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException
* Illuminate\Http\Client\ConnectionException
* RedisException
* Illuminate\Broadcasting\BroadcastException
* Illuminate\View\ViewException

---

# Ignore List

Support configurable ignored exceptions.

Example:

```php
'ignore_exceptions' => [
    Illuminate\Validation\ValidationException::class,
    Illuminate\Auth\AuthenticationException::class,
    Illuminate\Auth\Access\AuthorizationException::class,
    Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,
],
```

---

# Force Capture List

Support exceptions that must always be captured.

Example:

```php
'always_capture' => [
    Illuminate\Database\QueryException::class,
    PDOException::class,
],
```

---

# Message Normalization

Normalize dynamic values before generating fingerprints.

Examples:

```text
Duplicate entry '12345'
Duplicate entry '56789'
```

becomes:

```text
Duplicate entry '{value}'
```

Normalize:

* Numeric IDs
* UUIDs
* Email addresses
* IP addresses
* Timestamps
* GUIDs
* Tokens

---

# Fingerprint Generation

Generate a deterministic fingerprint:

```text
sha256(
    exception_class +
    normalized_message +
    file +
    line
)
```

The same logical issue should always generate the same fingerprint.

---

# Deduplication Rules

If fingerprint already exists:

* Increment occurrences
* Update last_seen_at timestamp

If fingerprint does not exist:

* Create a new error record
* Set first_seen_at timestamp

---

# Database Schema

Create table:

```text
error_events
```

Columns:

```text
id
fingerprint
exception_class
message
normalized_message
file
line
trace
environment
url
method
request_payload
user_id
ip_address
hostname
application_version
git_commit_hash
first_seen_at
last_seen_at
occurrences
severity
jira_ticket_key
processed
processed_at
metadata
created_at
updated_at
```

---

# API Endpoints

Create package routes.

## Get unprocessed errors

```http
GET /error-tracker/unprocessed
```

## Get error details

```http
GET /error-tracker/errors/{id}
```

## Mark processed

```http
POST /error-tracker/errors/{id}/processed
```

Example payload:

```json
{
  "jira_ticket_key": "APP-123"
}
```

---

# Artisan Commands

Implement:

```bash
php artisan error-tracker:list
php artisan error-tracker:stats
php artisan error-tracker:cleanup
php artisan error-tracker:reprocess
```

Future commands:

```bash
php artisan error-tracker:jira:sync
php artisan error-tracker:ai:analyze
```

---

# Configuration File

Create:

```text
config/error-tracker.php
```

Example:

```php
return [

    'enabled' => true,

    'capture_trace' => true,

    'capture_user' => true,

    'capture_request_payload' => false,

    'ignore_exceptions' => [
        Illuminate\Validation\ValidationException::class,
        Illuminate\Auth\AuthenticationException::class,
    ],

    'always_capture' => [
        Illuminate\Database\QueryException::class,
    ],

    'api_enabled' => true,

    'integrations' => [
        'jira' => false,
        'teams' => false,
        'slack' => false,
        'mcp' => false,
    ],
];
```

---

# Package Structure

```text
src/
 Models/
    ErrorEvent.php
 Services/
    ErrorCaptureService.php
    FingerprintGenerator.php
    MessageNormalizer.php
 Http/
 Console/
 Contracts/
 Support/
 Facades/
 Listeners/
 Exceptions/
 LaravelErrorTrackerServiceProvider.php

config/
database/
routes/
tests/
```

---

# Future Roadmap

Version 1:

* Exception capture
* Fingerprinting
* Deduplication
* API endpoints

Version 2:

* Jira integration
* Slack integration
* Teams integration

Version 3:

* AI root cause analysis
* Suggested fixes
* MCP integration

Version 4:

* Multi-project dashboard
* Cross-project analytics
* Regression detection
* Automatic PR generation

---

# Success Criteria

After installation:

```bash
composer require jasim-k/laravel-error-tracker
```

the package should:

* Automatically capture exceptions.
* Deduplicate identical issues.
* Store structured error data.
* Provide APIs for AI agents.
* Require zero application code changes.
* Work across multiple Laravel projects.
* Be production safe and low overhead.

