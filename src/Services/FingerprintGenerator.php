<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Services;

use JasimK\LaravelErrorTracker\Contracts\Fingerprinter;

class FingerprintGenerator implements Fingerprinter
{
    /**
     * sha256(exception_class + normalized_message + file + line)
     *
     * The same logical issue always produces the same fingerprint.
     */
    public function generate(
        string $exceptionClass,
        string $normalizedMessage,
        string $file,
        int|string $line
    ): string {
        return hash('sha256', implode('|', [
            $exceptionClass,
            $normalizedMessage,
            $file,
            (string) $line,
        ]));
    }
}
