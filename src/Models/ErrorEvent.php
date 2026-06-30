<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $fingerprint
 * @property string $exception_class
 * @property string $message
 * @property string $normalized_message
 * @property string $file
 * @property int|null $line
 * @property string|null $trace
 * @property string|null $environment
 * @property string|null $url
 * @property string|null $method
 * @property array|null $request_payload
 * @property string|null $user_id
 * @property string|null $ip_address
 * @property string|null $hostname
 * @property string|null $application_version
 * @property string|null $git_commit_hash
 * @property \Illuminate\Support\Carbon|null $first_seen_at
 * @property \Illuminate\Support\Carbon|null $last_seen_at
 * @property int $occurrences
 * @property string $severity
 * @property string|null $jira_ticket_key
 * @property bool $processed
 * @property \Illuminate\Support\Carbon|null $processed_at
 * @property array|null $metadata
 */
class ErrorEvent extends Model
{
    protected $table = 'error_events';

    protected $fillable = [
        'fingerprint',
        'exception_class',
        'message',
        'normalized_message',
        'file',
        'line',
        'trace',
        'environment',
        'url',
        'method',
        'request_payload',
        'user_id',
        'ip_address',
        'hostname',
        'application_version',
        'git_commit_hash',
        'first_seen_at',
        'last_seen_at',
        'occurrences',
        'severity',
        'jira_ticket_key',
        'processed',
        'processed_at',
        'metadata',
    ];

    protected $casts = [
        'line' => 'integer',
        'occurrences' => 'integer',
        'processed' => 'boolean',
        'request_payload' => 'array',
        'metadata' => 'array',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $connection = config('error-tracker.database.connection');

        if (! empty($connection)) {
            $this->setConnection($connection);
        }
    }

    public function scopeUnprocessed(Builder $query): Builder
    {
        return $query->where('processed', false);
    }

    public function scopeProcessed(Builder $query): Builder
    {
        return $query->where('processed', true);
    }
}
