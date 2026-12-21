<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('valuation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_id')->constrained();
            $table->string('method', 50);
            $table->date('as_of');
            $table->string('input_hash', 64);
            $table->json('inputs');
            $table->json('sources');
            $table->json('result');
            $table->timestampTz('estimated_at');
            $table->unique(['security_id', 'method', 'input_hash']);
            $table->index(['security_id', 'estimated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('valuation_runs');
    }
};
