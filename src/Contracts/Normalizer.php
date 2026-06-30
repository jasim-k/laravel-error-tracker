<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Contracts;

interface Normalizer
{
    /**
     * Replace dynamic values (ids, uuids, emails, ips, timestamps, tokens…)
     * in a message with stable placeholders so that logically identical
     * errors normalize to the same string.
     */
    public function normalize(string $message): string;
}
