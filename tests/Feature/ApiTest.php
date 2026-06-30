<?php

namespace JasimK\LaravelErrorTracker\Tests\Feature;

use JasimK\LaravelErrorTracker\Models\ErrorEvent;
use JasimK\LaravelErrorTracker\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ApiTest extends TestCase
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
            'occurrences' => 1,
            'severity' => 'error',
            'processed' => false,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ], $attributes));
    }

    #[Test]
    public function it_lists_only_unprocessed_errors(): void
    {
        $unprocessed = $this->makeError();
        $this->makeError(['processed' => true, 'processed_at' => now()]);

        $response = $this->getJson('/error-tracker/unprocessed');

        $response->assertOk();
        $this->assertSame(1, $response->json('total'));
        $this->assertSame($unprocessed->id, $response->json('data.0.id'));
    }

    #[Test]
    public function it_returns_error_details(): void
    {
        $error = $this->makeError();

        $this->getJson("/error-tracker/errors/{$error->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $error->id)
            ->assertJsonPath('data.exception_class', 'RuntimeException');
    }

    #[Test]
    public function missing_error_returns_404(): void
    {
        $this->getJson('/error-tracker/errors/999')->assertNotFound();
    }

    #[Test]
    public function it_marks_an_error_processed_with_a_jira_key(): void
    {
        $error = $this->makeError();

        $this->postJson("/error-tracker/errors/{$error->id}/processed", [
            'jira_ticket_key' => 'APP-123',
        ])
            ->assertOk()
            ->assertJsonPath('data.processed', true)
            ->assertJsonPath('data.jira_ticket_key', 'APP-123');

        $this->assertDatabaseHas('error_events', [
            'id' => $error->id,
            'processed' => true,
            'jira_ticket_key' => 'APP-123',
        ]);
    }
}
