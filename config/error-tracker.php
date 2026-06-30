<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use JasimK\LaravelErrorTracker\Http\Middleware\Authorize;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return [

    /*
    |--------------------------------------------------------------------------
    | Master Switch
    |--------------------------------------------------------------------------
    |
    | When disabled, the package will not register its exception capture hook
    | and no error events will be recorded. APIs and commands still work
    | against any data already stored.
    |
    */

    'enabled' => env('ERROR_TRACKER_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Capture Behaviour
    |--------------------------------------------------------------------------
    */

    'capture_trace' => env('ERROR_TRACKER_CAPTURE_TRACE', true),

    'capture_user' => env('ERROR_TRACKER_CAPTURE_USER', true),

    'capture_request_payload' => env('ERROR_TRACKER_CAPTURE_PAYLOAD', false),

    /*
    | Keys that should be redacted from the captured request payload.
    */
    'redact_keys' => [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'secret',
        'api_key',
        'authorization',
    ],

    /*
    |--------------------------------------------------------------------------
    | Ignore List
    |--------------------------------------------------------------------------
    |
    | Exceptions (and their subclasses) listed here will never be captured,
    | unless they also appear in the "always_capture" list below.
    |
    */

    'ignore_exceptions' => [
        ValidationException::class,
        AuthenticationException::class,
        AuthorizationException::class,
        NotFoundHttpException::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Always Capture List
    |--------------------------------------------------------------------------
    |
    | Exceptions listed here are always captured, even if they (or a parent
    | class) appear in the ignore list. This list takes precedence.
    |
    */

    'always_capture' => [
        QueryException::class,
        PDOException::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Severity Resolution
    |--------------------------------------------------------------------------
    |
    | The severity stored against an error event. The first matching class in
    | "severity_map" wins; otherwise "severity_default" is used.
    |
    */

    'severity_default' => 'error',

    'severity_map' => [
        QueryException::class => 'critical',
        PDOException::class => 'critical',
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP API
    |--------------------------------------------------------------------------
    */

    'api_enabled' => true,

    'route' => [
        'prefix' => 'error-tracker',

        // The API exposes stack traces, payloads and user ids. It is gated by
        // the "viewErrorTracker" authorization gate (see the package README),
        // which defaults to local-environment-only until you override it.
        'middleware' => ['api', Authorize::class],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage Limits
    |--------------------------------------------------------------------------
    |
    | Maximum number of characters stored for the message and stack trace.
    |
    */

    'limits' => [
        'message' => 60000,
        'trace' => 65000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | The database connection used to read and write error events. Null uses
    | the application's default connection.
    |
    */

    'database' => [
        'connection' => env('ERROR_TRACKER_DB_CONNECTION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Release Metadata
    |--------------------------------------------------------------------------
    */

    'application_version' => env('ERROR_TRACKER_APP_VERSION'),

    'git_commit_hash' => env('ERROR_TRACKER_GIT_COMMIT'),

    /*
    |--------------------------------------------------------------------------
    | Cleanup Defaults
    |--------------------------------------------------------------------------
    |
    | Used by `php artisan error-tracker:cleanup`. Records last seen before the
    | retention window are pruned. By default only processed errors are pruned.
    |
    */

    'cleanup' => [
        'days' => 30,
        'only_processed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Integrations (Roadmap)
    |--------------------------------------------------------------------------
    */

    'integrations' => [
        'jira' => false,
        'teams' => false,
        'slack' => false,
        'mcp' => false,
    ],

];
