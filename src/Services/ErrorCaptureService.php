<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use JasimK\LaravelErrorTracker\Contracts\Fingerprinter;
use JasimK\LaravelErrorTracker\Contracts\Normalizer;
use JasimK\LaravelErrorTracker\Exceptions\ShouldNotBeCaptured;
use JasimK\LaravelErrorTracker\Models\ErrorEvent;
use JasimK\LaravelErrorTracker\Support\Context;
use JasimK\LaravelErrorTracker\Support\Path;
use Throwable;

class ErrorCaptureService
{
    /** Avoid recursive capture if persistence itself raises an exception. */
    protected bool $capturing = false;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        protected Normalizer $normalizer,
        protected Fingerprinter $fingerprinter,
        protected array $config = [],
    ) {
    }

    /**
     * Capture a throwable. Returns the stored event, or null when the
     * exception was filtered out, capturing is disabled, or an internal
     * failure occurred. This method never throws.
     */
    public function capture(Throwable $e): ?ErrorEvent
    {
        if ($this->capturing) {
            return null;
        }

        try {
            if (! ($this->config['enabled'] ?? true)) {
                return null;
            }

            if (! $this->shouldCapture($e)) {
                return null;
            }

            $this->capturing = true;

            return $this->record($e);
        } catch (Throwable) {
            // Error tracking must never break the host application.
            return null;
        } finally {
            $this->capturing = false;
        }
    }

    /**
     * Decide whether an exception should be captured. The "always_capture"
     * list takes precedence over the ignore list.
     */
    public function shouldCapture(Throwable $e): bool
    {
        foreach (($this->config['always_capture'] ?? []) as $class) {
            if ($e instanceof $class) {
                return true;
            }
        }

        if ($e instanceof ShouldNotBeCaptured) {
            return false;
        }

        foreach (($this->config['ignore_exceptions'] ?? []) as $class) {
            if ($e instanceof $class) {
                return false;
            }
        }

        return true;
    }

    protected function record(Throwable $e): ErrorEvent
    {
        $class = get_class($e);
        $normalized = $this->normalizer->normalize((string) $e->getMessage());

        // Use a project-relative path so fingerprints stay stable across
        // zero-downtime deploys (whose absolute release paths change each time).
        $file = Path::relativeToBase($e->getFile());

        $fingerprint = $this->fingerprinter->generate(
            $class,
            $normalized,
            $file,
            $e->getLine()
        );

        // Deduplicate atomically: try to bump an existing row first. This is a
        // single UPDATE so concurrent identical errors cannot create dupes.
        if ($this->touch($fingerprint)) {
            return $this->find($fingerprint);
        }

        try {
            return $this->create($e, $class, $normalized, $file, $fingerprint);
        } catch (QueryException $insertFailure) {
            // Lost an insert race against another worker for the same
            // fingerprint (unique constraint): fall back to bumping the row.
            if ($this->isUniqueViolation($insertFailure) && $this->touch($fingerprint)) {
                return $this->find($fingerprint);
            }

            throw $insertFailure;
        }
    }

    /**
     * Increment occurrences and refresh last_seen_at for an existing
     * fingerprint. Returns true when a row was updated.
     */
    protected function touch(string $fingerprint): bool
    {
        return $this->newQuery()
            ->where('fingerprint', $fingerprint)
            ->update([
                'occurrences' => DB::raw('occurrences + 1'),
                'last_seen_at' => now(),
                'updated_at' => now(),
            ]) > 0;
    }

    protected function create(
        Throwable $e,
        string $class,
        string $normalized,
        string $file,
        string $fingerprint
    ): ErrorEvent {
        $context = Context::gather($this->config);

        $event = new ErrorEvent();
        $event->forceFill(array_merge([
            'fingerprint' => $fingerprint,
            'exception_class' => $class,
            'message' => $this->truncate((string) $e->getMessage(), $this->limit('message', 60000)),
            'normalized_message' => $normalized,
            'file' => $file,
            'line' => $e->getLine(),
            'trace' => ($this->config['capture_trace'] ?? true)
                ? $this->truncate($e->getTraceAsString(), $this->limit('trace', 65000))
                : null,
            'severity' => $this->severity($e),
            'occurrences' => 1,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
            'processed' => false,
        ], $context));
        $event->save();

        return $event;
    }

    protected function severity(Throwable $e): string
    {
        foreach (($this->config['severity_map'] ?? []) as $class => $level) {
            if ($e instanceof $class) {
                return $level;
            }
        }

        return $this->config['severity_default'] ?? 'error';
    }

    protected function find(string $fingerprint): ErrorEvent
    {
        return $this->newQuery()->where('fingerprint', $fingerprint)->firstOrFail();
    }

    protected function newQuery()
    {
        return (new ErrorEvent())->newQuery();
    }

    /**
     * Whether a query exception represents a unique/integrity constraint
     * violation (SQLSTATE 23xxx), as opposed to an unrelated database error.
     */
    protected function isUniqueViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

        return str_starts_with($sqlState, '23');
    }

    protected function limit(string $key, int $default): int
    {
        return (int) ($this->config['limits'][$key] ?? $default);
    }

    protected function truncate(string $value, int $limit): string
    {
        return mb_strlen($value) > $limit
            ? mb_substr($value, 0, $limit)
            : $value;
    }
}
