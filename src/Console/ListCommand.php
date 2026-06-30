<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Console;

use Illuminate\Console\Command;
use JasimK\LaravelErrorTracker\Models\ErrorEvent;

class ListCommand extends Command
{
    protected $signature = 'error-tracker:list
        {--limit=20 : Maximum number of errors to display}
        {--unprocessed : Only show unprocessed errors}
        {--processed : Only show processed errors}
        {--severity= : Filter by severity}';

    protected $description = 'List captured error events';

    public function handle(): int
    {
        $query = ErrorEvent::query()->orderByDesc('last_seen_at');

        if ($this->option('unprocessed')) {
            $query->unprocessed();
        }

        if ($this->option('processed')) {
            $query->processed();
        }

        if ($severity = $this->option('severity')) {
            $query->where('severity', $severity);
        }

        $errors = $query->limit((int) $this->option('limit'))->get();

        if ($errors->isEmpty()) {
            $this->info('No error events found.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Severity', 'Exception', 'Message', 'Count', 'Last seen', 'Processed'],
            $errors->map(fn (ErrorEvent $e) => [
                $e->id,
                $e->severity,
                class_basename($e->exception_class),
                \Illuminate\Support\Str::limit($e->message, 50),
                $e->occurrences,
                optional($e->last_seen_at)->diffForHumans(),
                $e->processed ? 'yes' : 'no',
            ])->all()
        );

        return self::SUCCESS;
    }
}
