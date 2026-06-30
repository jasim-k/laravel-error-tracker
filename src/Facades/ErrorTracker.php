<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Facades;

use Illuminate\Support\Facades\Facade;
use JasimK\LaravelErrorTracker\Models\ErrorEvent;
use JasimK\LaravelErrorTracker\Services\ErrorCaptureService;

/**
 * @method static ErrorEvent|null capture(\Throwable $e)
 * @method static bool shouldCapture(\Throwable $e)
 *
 * @see ErrorCaptureService
 */
class ErrorTracker extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ErrorCaptureService::class;
    }
}
