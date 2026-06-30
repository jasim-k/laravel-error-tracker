<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Services;

use JasimK\LaravelErrorTracker\Contracts\Normalizer;

class MessageNormalizer implements Normalizer
{
    /**
     * Ordered replacement patterns. Order matters: the most specific patterns
     * (which may otherwise be partially consumed by a broader pattern) run
     * first. For example emails contain dots and digits, so they are
     * normalized before IP addresses and numeric ids.
     *
     * @var array<string, string>
     */
    protected array $patterns = [
        // Email addresses.
        '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/' => '{email}',

        // UUIDs and GUIDs (with optional surrounding braces).
        '/\{?[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}\}?/' => '{uuid}',

        // ISO-8601 date-times (optionally with fractional seconds / timezone).
        '/\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+\-]\d{2}:?\d{2})?/' => '{timestamp}',

        // Plain dates and times.
        '/\d{4}-\d{2}-\d{2}/' => '{timestamp}',
        '/\d{2}:\d{2}:\d{2}/' => '{timestamp}',

        // IPv4 and (simplified) IPv6 addresses.
        '/\b\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\b/' => '{ip}',
        '/\b(?:[0-9a-fA-F]{1,4}:){2,7}[0-9a-fA-F]{1,4}\b/' => '{ip}',

        // Bearer tokens.
        '/[Bb]earer\s+[A-Za-z0-9._\-]+/' => 'Bearer {token}',

        // Hex hashes / opaque tokens (md5, sha, api keys…).
        '/\b[0-9a-fA-F]{32,}\b/' => '{token}',
        '/\b[A-Za-z0-9_\-]{24,}\b/' => '{token}',

        // Hexadecimal numbers.
        '/\b0x[0-9a-fA-F]+\b/' => '{value}',

        // Numeric ids and numbers (integer or decimal).
        '/\b\d+(?:\.\d+)?\b/' => '{value}',
    ];

    public function normalize(string $message): string
    {
        foreach ($this->patterns as $pattern => $replacement) {
            $result = preg_replace($pattern, $replacement, $message);

            // preg_replace returns null on error; keep the previous value.
            if ($result !== null) {
                $message = $result;
            }
        }

        return trim($message);
    }
}
