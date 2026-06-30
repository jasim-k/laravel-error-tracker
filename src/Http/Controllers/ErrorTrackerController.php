<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JasimK\LaravelErrorTracker\Models\ErrorEvent;

class ErrorTrackerController
{
    /**
     * GET /error-tracker/unprocessed
     *
     * Paginated list of errors that have not yet been processed, most
     * recently seen first.
     */
    public function unprocessed(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $errors = ErrorEvent::query()
            ->unprocessed()
            ->orderByDesc('last_seen_at')
            ->paginate($perPage);

        return response()->json($errors);
    }

    /**
     * GET /error-tracker/errors/{id}
     */
    public function show(string $id): JsonResponse
    {
        $error = ErrorEvent::query()->findOrFail($id);

        return response()->json(['data' => $error]);
    }

    /**
     * POST /error-tracker/errors/{id}/processed
     *
     * Body: { "jira_ticket_key": "APP-123" }  (optional)
     */
    public function markProcessed(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'jira_ticket_key' => ['nullable', 'string', 'max:255'],
        ]);

        $error = ErrorEvent::query()->findOrFail($id);

        $error->forceFill([
            'processed' => true,
            'processed_at' => now(),
            'jira_ticket_key' => $validated['jira_ticket_key'] ?? $error->jira_ticket_key,
        ])->save();

        return response()->json(['data' => $error]);
    }
}
