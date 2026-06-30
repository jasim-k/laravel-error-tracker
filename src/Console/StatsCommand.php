<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Console;

use Illuminate\Console\Command;
use JasimK\LaravelErrorTracker\Models\ErrorEvent;

class StatsCommand extends Command
{
    protected $signature = 'error-tracker:stats {--top=5 : Number of top errors to display}';

    protected $description = 'Show aggregate statistics about captured errors';

    public function handle(): int
    {
        $total = ErrorEvent::query()->count();

        if ($total === 0) {
            $this->info('No error events have been captured yet.');

            return self::SUCCESS;
        }

        $unprocessed = ErrorEvent::query()->unprocessed()->count();
        $occurrences = (int) ErrorEvent::query()->sum('occurrences');

        $this->table(['Metric', 'Value'], [
            ['Unique errors', $total],
            ['Total occurrences', $occurrences],
            ['Unprocessed', $unprocessed],
            ['Processed', $total - $unprocessed],
        ]);

        $this->newLine();
        $this->line('<comment>By severity</comment>');
        $this->table(
            ['Severity', 'Unique', 'Occurrences'],
            ErrorEvent::query()
                ->selectRaw('severity, count(*) as unique_count, sum(occurrences) as total')
                ->groupBy('severity')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [$row->severity, $row->unique_count, $row->total])
                ->all()
        );

        $this->newLine();
        $this->line('<comment>Top errors by occurrences</comment>');
        $this->table(
            ['ID', 'Exception', 'Count', 'Last seen'],
            ErrorEvent::query()
                ->orderByDesc('occurrences')
                ->limit((int) $this->option('top'))
                ->get()
                ->map(fn (ErrorEvent $e) => [
                    $e->id,
                    class_basename($e->exception_class),
                    $e->occurrences,
                    optional($e->last_seen_at)->diffForHumans(),
                ])
                ->all()
        );

        return self::SUCCESS;
    }
}
