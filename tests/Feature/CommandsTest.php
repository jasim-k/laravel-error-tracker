<?php

namespace JasimK\LaravelErrorTracker\Tests\Feature;

use JasimK\LaravelErrorTracker\Models\ErrorEvent;
use JasimK\LaravelErrorTracker\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CommandsTest extends TestCase
{
    private function makeError(array $attributes = []): ErrorEvent
    {
        return ErrorEvent::query()->create(array_merge([
            'fingerprint' => bin2hex(random_bytes(16)),
            'exception_class' => 'RuntimeException',
            'message' => 'boom',
            'normalized_message' => 'boom',
            'file' => '/app/Foo.php',
            'line' => 10,
            'occurrences' => 3,
            'severity' => 'error',
            'processed' => false,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ], $attributes));
    }

    #[Test]
    public function list_command_runs_and_shows_errors(): void
    {
        $this->makeError();

        $this->artisan('error-tracker:list')
            ->assertSuccessful()
            ->expectsOutputToContain('RuntimeException');
    }

    #[Test]
    public function list_command_reports_when_empty(): void
    {
        $this->artisan('error-tracker:list')
            ->expectsOutputToContain('No error events found.')
            ->assertSuccessful();
    }

    #[Test]
    public function stats_command_runs(): void
    {
        $this->makeError(['occurrences' => 5]);

        $this->artisan('error-tracker:stats')
            ->expectsOutputToContain('Total occurrences')
            ->assertSuccessful();
    }

    #[Test]
    public function cleanup_command_prunes_old_processed_errors(): void
    {
        $this->makeError([
            'processed' => true,
            'processed_at' => now()->subDays(60),
            'last_seen_at' => now()->subDays(60),
        ]);
        $recent = $this->makeError(['last_seen_at' => now()]);

        $this->artisan('error-tracker:cleanup', ['--days' => 30, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseCount('error_events', 1);
        $this->assertDatabaseHas('error_events', ['id' => $recent->id]);
    }

    #[Test]
    public function reprocess_command_reopens_processed_errors(): void
    {
        $error = $this->makeError(['processed' => true, 'processed_at' => now()]);

        $this->artisan('error-tracker:reprocess', ['--all' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('error_events', [
            'id' => $error->id,
            'processed' => false,
            'processed_at' => null,
        ]);
    }

    #[Test]
    public function reprocess_requires_an_id_or_all_flag(): void
    {
        $this->artisan('error-tracker:reprocess')->assertFailed();
    }
}
