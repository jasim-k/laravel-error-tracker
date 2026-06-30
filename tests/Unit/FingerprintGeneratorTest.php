<?php

namespace JasimK\LaravelErrorTracker\Tests\Unit;

use JasimK\LaravelErrorTracker\Services\FingerprintGenerator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class FingerprintGeneratorTest extends TestCase
{
    private FingerprintGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new FingerprintGenerator();
    }

    #[Test]
    public function it_is_deterministic(): void
    {
        $a = $this->generator->generate(RuntimeException::class, 'boom', '/app/Foo.php', 10);
        $b = $this->generator->generate(RuntimeException::class, 'boom', '/app/Foo.php', 10);

        $this->assertSame($a, $b);
        $this->assertSame(64, strlen($a), 'sha256 hex digest is 64 chars');
    }

    #[Test]
    public function a_different_line_yields_a_different_fingerprint(): void
    {
        $a = $this->generator->generate(RuntimeException::class, 'boom', '/app/Foo.php', 10);
        $b = $this->generator->generate(RuntimeException::class, 'boom', '/app/Foo.php', 11);

        $this->assertNotSame($a, $b);
    }

    #[Test]
    public function matches_a_raw_sha256_of_the_joined_parts(): void
    {
        $expected = hash('sha256', implode('|', [RuntimeException::class, 'boom', '/app/Foo.php', '10']));

        $this->assertSame(
            $expected,
            $this->generator->generate(RuntimeException::class, 'boom', '/app/Foo.php', 10)
        );
    }
}
