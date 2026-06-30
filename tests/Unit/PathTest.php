<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Tests\Unit;

use JasimK\LaravelErrorTracker\Services\FingerprintGenerator;
use JasimK\LaravelErrorTracker\Support\Path;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PathTest extends TestCase
{
    #[Test]
    public function it_strips_the_base_path(): void
    {
        $this->assertSame(
            'app/Services/Foo.php',
            Path::relativeToBase('/var/www/releases/20240601/app/Services/Foo.php', '/var/www/releases/20240601')
        );
    }

    #[Test]
    public function it_leaves_paths_outside_the_base_untouched(): void
    {
        $this->assertSame(
            '/usr/lib/php/something.php',
            Path::relativeToBase('/usr/lib/php/something.php', '/var/www/app')
        );
    }

    #[Test]
    public function the_same_file_in_different_release_dirs_fingerprints_identically(): void
    {
        $generator = new FingerprintGenerator();

        $a = Path::relativeToBase('/var/www/releases/AAA/app/Foo.php', '/var/www/releases/AAA');
        $b = Path::relativeToBase('/var/www/releases/BBB/app/Foo.php', '/var/www/releases/BBB');

        $this->assertSame(
            $generator->generate('RuntimeException', 'boom', $a, 10),
            $generator->generate('RuntimeException', 'boom', $b, 10),
            'A deploy must not change the fingerprint of the same logical error.'
        );
    }
}
