<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates the error-tracker API behind the "viewErrorTracker" authorization gate.
 *
 * The package ships a safe default (local environment only). Applications
 * should override it in their own AuthServiceProvider, e.g.:
 *
 *   Gate::define('viewErrorTracker', fn ($user) => $user?->isAdmin());
 */
class Authorize
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Gate::check('viewErrorTracker', [$request->user()])) {
            abort(403);
        }

        return $next($request);
    }
}
