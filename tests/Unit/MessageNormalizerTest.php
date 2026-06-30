<?php

namespace JasimK\LaravelErrorTracker\Tests\Unit;

use JasimK\LaravelErrorTracker\Services\MessageNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MessageNormalizerTest extends TestCase
{
    private MessageNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new MessageNormalizer();
    }

    #[Test]
    public function it_normalizes_numeric_ids_to_a_placeholder(): void
    {
        $this->assertSame(
            "Duplicate entry '{value}'",
            $this->normalizer->normalize("Duplicate entry '12345'")
        );
    }

    #[Test]
    public function distinct_dynamic_values_normalize_to_the_same_string(): void
    {
        $a = $this->normalizer->normalize("Duplicate entry '12345'");
        $b = $this->normalizer->normalize("Duplicate entry '56789'");

        $this->assertSame($a, $b);
    }

    #[Test]
    #[DataProvider('dynamicValues')]
    public function it_normalizes_dynamic_values(string $input, string $expected): void
    {
        $this->assertSame($expected, $this->normalizer->normalize($input));
    }

    public static function dynamicValues(): array
    {
        return [
            'email' => ['User john.doe@example.com not found', 'User {email} not found'],
            'uuid' => ['Model 550e8400-e29b-41d4-a716-446655440000 missing', 'Model {uuid} missing'],
            'ipv4' => ['Connection refused from 192.168.1.100', 'Connection refused from {ip}'],
            'timestamp' => ['Failed at 2024-01-15T10:30:00Z', 'Failed at {timestamp}'],
            'date' => ['Expired on 2024-01-15', 'Expired on {timestamp}'],
            'hash token' => ['Invalid token d41d8cd98f00b204e9800998ecf8427e', 'Invalid token {token}'],
        ];
    }
}
