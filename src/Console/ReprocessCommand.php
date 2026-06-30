<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Console;

use Illuminate\Console\Command;
use JasimK\LaravelErrorTracker\Models\ErrorEvent;

class ReprocessCommand extends Command
{
    protected $signature = 'error-tracker:reprocess
        {id? : The id of a specific error to reopen}
        {--all : Reopen every processed error}';

    protected $description = 'Mark processed errors as unprocessed so they re-enter the queue';

    public function handle(): int
    {
        $id = $this->argument('id');

        if (! $id && ! $this->option('all')) {
            $this->error('Provide an error id or pass --all.');

            return self::FAILURE;
        }

        $query = ErrorEvent::query()->processed();

        if ($id) {
            $query->whereKey($id);
        }

        $count = $query->count();

        if ($count === 0) {
            $this->info('No processed errors matched.');

            return self::SUCCESS;
        }

        $updated = $query->update([
            'processed' => false,
            'processed_at' => null,
            'updated_at' => now(),
        ]);

        $this->info("Reopened {$updated} error event(s).");

        return self::SUCCESS;
    }
}
