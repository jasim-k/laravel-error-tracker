<?php

namespace JasimK\LaravelErrorTracker\Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use JasimK\LaravelErrorTracker\Models\ErrorEvent;
use JasimK\LaravelErrorTracker\Services\ErrorCaptureService;
use JasimK\LaravelErrorTracker\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ErrorCaptureTest extends TestCase
{
    private function service(): ErrorCaptureService
    {
        return $this->app->make(ErrorCaptureService::class);
    }

    /** Build exceptions from a single source location so file+line are stable. */
    private function boom(string $message): RuntimeException
    {
        return new RuntimeException($message);
    }

    #[Test]
    public function it_stores_a_new_error_event(): void
    {
        $event = $this->service()->capture(new RuntimeException('Something broke at 12:00:00'));

        $this->assertNotNull($event);
        $this->assertDatabaseCount('error_events', 1);
        $this->assertSame(RuntimeException::class, $event->exception_class);
        $this->assertSame(1, $event->occurrences);
        $this->assertNotNull($event->first_seen_at);
        $this->assertNotNull($event->fingerprint);
        $this->assertFalse($event->processed);
    }

    #[Test]
    public function it_deduplicates_logically_identical_errors(): void
    {
        $service = $this->service();

        $first = $service->capture($this->boom("Duplicate entry '111'"));
        $second = $service->capture($this->boom("Duplicate entry '222'"));

        $this->assertDatabaseCount('error_events', 1);
        $this->assertSame($first->id, $second->fresh()->id);
        $this->assertSame(2, $second->fresh()->occurrences);
    }

    #[Test]
    public function it_respects_the_ignore_list(): void
    {
        config()->set('error-tracker.ignore_exceptions', [RuntimeException::class]);
        config()->set('error-tracker.always_capture', []);

        $event = $this->service()->capture(new RuntimeException('ignored'));

        $this->assertNull($event);
        $this->assertDatabaseCount('error_events', 0);
    }

    #[Test]
    public function always_capture_overrides_the_ignore_list(): void
    {
        config()->set('error-tracker.ignore_exceptions', [RuntimeException::class]);
        config()->set('error-tracker.always_capture', [RuntimeException::class]);

        $event = $this->service()->capture(new RuntimeException('forced'));

        $this->assertNotNull($event);
        $this->assertDatabaseCount('error_events', 1);
    }

    #[Test]
    public function capturing_is_disabled_when_the_master_switch_is_off(): void
    {
        config()->set('error-tracker.enabled', false);

        $this->assertNull($this->service()->capture(new RuntimeException('nope')));
        $this->assertDatabaseCount('error_events', 0);
    }

    #[Test]
    public function reported_exceptions_are_captured_via_the_handler_hook(): void
    {
        // Proves zero-config wiring: reporting through Laravel's handler records.
        $this->app->make(ExceptionHandler::class)->report(new RuntimeException('reported boom'));

        $this->assertDatabaseHas('error_events', [
            'exception_class' => RuntimeException::class,
        ]);
    }

    #[Test]
    public function always_capture_records_framework_suppressed_exceptions(): void
    {
        // NotFoundHttpException is in Laravel's internalDontReport list, so a
        // reportable callback would never see it. The handler decorator does.
        config()->set('error-tracker.always_capture', [NotFoundHttpException::class]);

        $this->app->make(ExceptionHandler::class)->report(new NotFoundHttpException('missing'));

        $this->assertDatabaseHas('error_events', [
            'exception_class' => NotFoundHttpException::class,
        ]);
    }
}
