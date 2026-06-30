<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use JasimK\LaravelErrorTracker\Http\Middleware\Authorize;
use JasimK\LaravelErrorTracker\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class AuthorizationTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // Re-enable the gate middleware that the base TestCase clears.
        $app['config']->set('error-tracker.route.middleware', [Authorize::class]);
    }

    #[Test]
    public function the_api_is_forbidden_by_default_outside_local(): void
    {
        // Testbench runs in the "testing" environment, and the package's default
        // gate only allows "local", so access is denied out of the box.
        $this->getJson('/error-tracker/unprocessed')->assertForbidden();
    }

    #[Test]
    public function the_api_is_accessible_when_the_gate_grants_access(): void
    {
        Gate::define('viewErrorTracker', fn ($user = null) => true);

        $this->getJson('/error-tracker/unprocessed')->assertOk();
    }
}
