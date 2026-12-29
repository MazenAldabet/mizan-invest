<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paper_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->json('policy');
            $table->string('sharia_policy');
            $table->unsignedBigInteger('cash');
            $table->bigInteger('equity');
            $table->bigInteger('peak');
            $table->bigInteger('daily_open');
            $table->bigInteger('weekly_open');
            $table->date('session_date');
            $table->unsignedInteger('losses')->default(0);
            $table->timestampTz('cooldown_until')->nullable();
            $table->boolean('halted')->default(false);
            $table->unsignedInteger('epoch')->default(1);
            $table->timestampsTz();
        });

        Schema::create('paper_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paper_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('security_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('filled')->default(0);
            $table->unsignedInteger('remaining');
            $table->unsignedInteger('limit_cents');
            $table->unsignedInteger('stop_cents');
            $table->unsignedInteger('target_cents');
            $table->unsignedInteger('mark');
            $table->string('observed_at', 30);
            $table->unsignedBigInteger('cost')->default(0);
            $table->bigInteger('realized')->default(0);
            $table->boolean('closing')->default(false);
            $table->string('status', 16);
            $table->timestampsTz();
            $table->index(['paper_account_id', 'security_id', 'status']);
        });

        Schema::create('paper_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paper_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('paper_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('request_id');
            $table->string('digest', 64);
            $table->string('action', 20);
            $table->string('reason');
            $table->bigInteger('cash_delta');
            $table->json('evidence');
            $table->timestampTz('created_at');
            $table->unique(['paper_account_id', 'request_id']);
            $table->index(['paper_account_id', 'id']);
            $table->index(['paper_account_id', 'paper_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paper_events');
        Schema::dropIfExists('paper_orders');
        Schema::dropIfExists('paper_accounts');
    }
};
