<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use JasimK\LaravelErrorTracker\Console\CleanupCommand;
use JasimK\LaravelErrorTracker\Console\ListCommand;
use JasimK\LaravelErrorTracker\Console\ReprocessCommand;
use JasimK\LaravelErrorTracker\Console\StatsCommand;
use JasimK\LaravelErrorTracker\Contracts\Fingerprinter;
use JasimK\LaravelErrorTracker\Contracts\Normalizer;
use JasimK\LaravelErrorTracker\Exceptions\TrackingExceptionHandler;
use JasimK\LaravelErrorTracker\Services\ErrorCaptureService;
use JasimK\LaravelErrorTracker\Services\FingerprintGenerator;
use JasimK\LaravelErrorTracker\Services\MessageNormalizer;

class LaravelErrorTrackerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/error-tracker.php', 'error-tracker');

        $this->app->singleton(Normalizer::class, MessageNormalizer::class);
        $this->app->singleton(Fingerprinter::class, FingerprintGenerator::class);

        $this->app->singleton(ErrorCaptureService::class, function ($app) {
            return new ErrorCaptureService(
                $app->make(Normalizer::class),
                $app->make(Fingerprinter::class),
                (array) $app['config']->get('error-tracker', []),
            );
        });

        $this->app->alias(ErrorCaptureService::class, 'error-tracker');
    }

    public function boot(): void
    {
        $this->registerPublishing();
        $this->registerCommands();
        $this->registerAuthorization();
        $this->registerRoutes();
        $this->registerExceptionCapture();
    }

    protected function registerPublishing(): void
    {
        $this->publishes([
            __DIR__.'/../config/error-tracker.php' => config_path('error-tracker.php'),
        ], 'laravel-error-tracker-config');

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'laravel-error-tracker-migrations');
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ListCommand::class,
                StatsCommand::class,
                CleanupCommand::class,
                ReprocessCommand::class,
            ]);
        }
    }

    /**
     * Provide a safe-by-default authorization gate for the API. Applications can
     * override "viewErrorTracker" in their own AuthServiceProvider (which boots
     * after this provider, so a user definition always wins).
     */
    protected function registerAuthorization(): void
    {
        if (! Gate::has('viewErrorTracker')) {
            Gate::define('viewErrorTracker', function ($user = null) {
                return $this->app->environment('local');
            });
        }
    }

    protected function registerRoutes(): void
    {
        if (! $this->app['config']->get('error-tracker.api_enabled', true)) {
            return;
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        Route::group([
            'prefix' => $this->app['config']->get('error-tracker.route.prefix', 'error-tracker'),
            'middleware' => $this->app['config']->get('error-tracker.route.middleware', ['api']),
        ], function () {
            $this->loadRoutesFrom(__DIR__.'/../routes/error-tracker.php');
        });
    }

    /**
     * Wrap the application's exception handler so that every throwable reaching
     * it is captured — with zero changes to the application's handler. This
     * decorator approach (unlike a reportable callback) also sees exceptions the
     * framework suppresses from reporting, so "always_capture" works for them.
     */
    protected function registerExceptionCapture(): void
    {
        if (! $this->app['config']->get('error-tracker.enabled', true)) {
            return;
        }

        $this->app->extend(ExceptionHandler::class, function (ExceptionHandler $handler, $app) {
            return new TrackingExceptionHandler($handler, $app->make(ErrorCaptureService::class));
        });
    }
}
