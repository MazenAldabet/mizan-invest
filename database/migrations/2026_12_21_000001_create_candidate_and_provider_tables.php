<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30);
            $table->date('as_of');
            $table->string('source_url');
            $table->string('content_hash', 64);
            $table->unsignedInteger('source_rows');
            $table->unsignedInteger('excluded_rows');
            $table->timestampTz('observed_at');
            $table->unique(['source', 'as_of', 'content_hash']);
            $table->index(['source', 'as_of', 'id']);
        });

        Schema::create('candidate_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_snapshot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('security_id')->nullable()->constrained();
            $table->string('source_ticker', 20);
            $table->unsignedInteger('position');
            $table->string('match_status', 30);
            $table->unique(['candidate_snapshot_id', 'source_ticker']);
            $table->index(['security_id', 'candidate_snapshot_id']);
        });

        Schema::create('provider_budget_locks', function (Blueprint $table) {
            $table->string('provider', 30)->primary();
        });

        Schema::create('provider_requests', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('symbol', 20);
            $table->timestampTz('requested_at');
            $table->unsignedBigInteger('response_bytes');
            $table->index(['provider', 'requested_at']);
            $table->index(['provider', 'symbol', 'requested_at']);
        });

        Schema::create('source_sync_statuses', function (Blueprint $table) {
            $table->string('source', 30)->primary();
            $table->string('status', 30);
            $table->timestampTz('last_attempt_at')->nullable();
            $table->timestampTz('last_success_at')->nullable();
            $table->string('error', 255)->nullable();
        });

        Schema::create('data_sync_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_id')->constrained();
            $table->string('dataset', 30);
            $table->string('status', 30);
            $table->timestampTz('last_attempt_at')->nullable();
            $table->timestampTz('last_success_at')->nullable();
            $table->unsignedInteger('rows_added')->default(0);
            $table->string('error', 255)->nullable();
            $table->unique(['security_id', 'dataset']);
            $table->index(['dataset', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_sync_statuses');
        Schema::dropIfExists('source_sync_statuses');
        Schema::dropIfExists('provider_requests');
        Schema::dropIfExists('provider_budget_locks');
        Schema::dropIfExists('candidate_memberships');
        Schema::dropIfExists('candidate_snapshots');
    }
};
