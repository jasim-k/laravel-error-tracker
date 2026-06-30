<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Support;

use Illuminate\Support\Arr;
use Throwable;

class Context
{
    /**
     * Gather the runtime context surrounding an exception.
     *
     * Everything here is best-effort and defensively wrapped: building the
     * context must never throw, otherwise capturing an error could itself
     * break the request.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function gather(array $config): array
    {
        $data = [
            'environment' => static::environment(),
            'hostname' => gethostname() ?: null,
            'application_version' => $config['application_version'] ?? null,
            'git_commit_hash' => $config['git_commit_hash'] ?? null,
            'url' => null,
            'method' => null,
            'ip_address' => null,
            'request_payload' => null,
            'user_id' => null,
        ];

        if (($config['capture_user'] ?? true)) {
            $data['user_id'] = static::userId();
        }

        if (function_exists('app') && app()->runningInConsole()) {
            return $data;
        }

        try {
            $request = request();

            if ($request !== null) {
                $data['url'] = $request->fullUrl();
                $data['method'] = $request->method();
                $data['ip_address'] = $request->ip();

                if (($config['capture_request_payload'] ?? false)) {
                    $data['request_payload'] = static::sanitize(
                        $request->all(),
                        $config['redact_keys'] ?? []
                    );
                }
            }
        } catch (Throwable) {
            // Ignore — context is optional.
        }

        return $data;
    }

    protected static function environment(): ?string
    {
        try {
            return app()->environment();
        } catch (Throwable) {
            return null;
        }
    }

    protected static function userId(): int|string|null
    {
        try {
            return auth()->id();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $redactKeys
     * @return array<string, mixed>
     */
    protected static function sanitize(array $payload, array $redactKeys): array
    {
        $redact = array_map('strtolower', $redactKeys);

        array_walk_recursive($payload, function (&$value, $key) use ($redact) {
            if (is_string($key) && in_array(strtolower($key), $redact, true)) {
                $value = '[REDACTED]';
            }
        });

        // Guard against extremely large payloads.
        if (count(Arr::dot($payload)) > 500) {
            return ['_truncated' => true];
        }

        return $payload;
    }
}
