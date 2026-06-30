<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_events', function (Blueprint $table) {
            $table->id();

            $table->string('fingerprint', 64)->unique();
            $table->string('exception_class');
            $table->text('message');
            $table->text('normalized_message');
            $table->text('file');
            $table->unsignedInteger('line')->nullable();
            $table->longText('trace')->nullable();

            $table->string('environment')->nullable();
            $table->text('url')->nullable();
            $table->string('method', 10)->nullable();
            $table->json('request_payload')->nullable();

            $table->string('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('hostname')->nullable();

            $table->string('application_version')->nullable();
            $table->string('git_commit_hash')->nullable();

            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->unsignedBigInteger('occurrences')->default(1);

            $table->string('severity')->default('error');

            $table->string('jira_ticket_key')->nullable();

            $table->boolean('processed')->default(false);
            $table->timestamp('processed_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();

            // Serves the primary API query: unprocessed errors, newest first.
            $table->index(['processed', 'last_seen_at']);
            // Serves the cleanup query: prune by last_seen_at.
            $table->index('last_seen_at');
            $table->index('severity');
            $table->index('exception_class');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_events');
    }
};
