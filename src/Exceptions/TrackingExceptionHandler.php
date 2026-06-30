<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Exceptions;

use Illuminate\Contracts\Debug\ExceptionHandler;
use JasimK\LaravelErrorTracker\Services\ErrorCaptureService;
use Throwable;

/**
 * Decorates the application's exception handler so every throwable that reaches
 * the handler is offered to the capture service — including exceptions the
 * framework suppresses from reporting (HTTP, validation, auth, model-not-found).
 *
 * Capturing happens *before* delegating to the inner handler, so the
 * "always_capture" list can force-capture exceptions that the inner handler's
 * shouldntReport() would otherwise skip. The capture service applies its own
 * ignore/always filtering, and never throws.
 */
class TrackingExceptionHandler implements ExceptionHandler
{
    public function __construct(
        protected ExceptionHandler $handler,
        protected ErrorCaptureService $capture,
    ) {
    }

    public function report(Throwable $e)
    {
        $this->capture->capture($e);

        $this->handler->report($e);
    }

    public function shouldReport(Throwable $e)
    {
        return $this->handler->shouldReport($e);
    }

    public function render($request, Throwable $e)
    {
        return $this->handler->render($request, $e);
    }

    public function renderForConsole($output, Throwable $e)
    {
        $this->handler->renderForConsole($output, $e);
    }

    /**
     * Forward any other handler methods (e.g. dontReport, ignore) to the
     * decorated instance so third-party handler extensions keep working.
     *
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->handler->{$method}(...$arguments);
    }
}
