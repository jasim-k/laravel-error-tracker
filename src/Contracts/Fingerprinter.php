<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Contracts;

interface Fingerprinter
{
    /**
     * Produce a deterministic fingerprint for a logical error.
     */
    public function generate(
        string $exceptionClass,
        string $normalizedMessage,
        string $file,
        int|string $line
    ): string;
}
