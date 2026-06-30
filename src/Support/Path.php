<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Support;

use Throwable;

class Path
{
    /**
     * Make a file path relative to the application base path so that stored
     * files — and the fingerprints derived from them — stay stable across
     * zero-downtime deploys whose absolute release path changes each time.
     */
    public static function relativeToBase(string $file, ?string $base = null): string
    {
        if ($file === '') {
            return $file;
        }

        try {
            $base ??= base_path();
        } catch (Throwable) {
            return $file;
        }

        $base = rtrim($base, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        return str_starts_with($file, $base)
            ? substr($file, strlen($base))
            : $file;
    }
}
