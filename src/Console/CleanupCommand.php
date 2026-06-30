<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Console;

use Illuminate\Console\Command;
use JasimK\LaravelErrorTracker\Models\ErrorEvent;

class CleanupCommand extends Command
{
    protected $signature = 'error-tracker:cleanup
        {--days= : Delete errors last seen before this many days ago}
        {--all : Include unprocessed errors (by default only processed errors are pruned)}
        {--force : Do not ask for confirmation}';

    protected $description = 'Prune old error events outside the retention window';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('error-tracker.cleanup.days', 30));
        $onlyProcessed = ! $this->option('all') && config('error-tracker.cleanup.only_processed', true);

        $cutoff = now()->subDays($days);

        $query = ErrorEvent::query()->where('last_seen_at', '<', $cutoff);

        if ($onlyProcessed) {
            $query->processed();
        }

        $count = $query->count();

        if ($count === 0) {
            $this->info('Nothing to clean up.');

            return self::SUCCESS;
        }

        $scope = $onlyProcessed ? 'processed' : 'all';

        if (! $this->option('force') && ! $this->confirm(
            "Delete {$count} {$scope} error(s) last seen before {$cutoff->toDateTimeString()}?"
        )) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $deleted = $query->delete();

        $this->info("Deleted {$deleted} error event(s).");

        return self::SUCCESS;
    }
}
