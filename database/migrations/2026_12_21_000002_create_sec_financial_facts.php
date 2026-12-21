<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issuer_id')->constrained();
            $table->string('accession', 20)->unique();
            $table->string('form_type', 10);
            $table->date('filed_date');
            $table->date('report_date')->nullable();
            $table->timestampTz('accepted_at')->nullable();
            $table->string('source_url');
            $table->index(['issuer_id', 'filed_date']);
        });

        Schema::create('financial_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issuer_id')->constrained();
            $table->foreignId('filing_id')->constrained();
            $table->string('taxonomy', 20);
            $table->string('source_tag', 150);
            $table->string('metric_code', 60);
            $table->string('unit', 20);
            $table->date('period_start')->nullable();
            $table->date('period_end');
            $table->decimal('value', 38, 10);
            $table->unsignedSmallInteger('fiscal_year')->nullable();
            $table->string('fiscal_period', 10)->nullable();
            $table->string('frame', 30)->nullable();
            $table->timestampTz('recorded_at');
            $table->string('source_url');
            $table->string('content_hash', 64)->unique();
            $table->index(['issuer_id', 'metric_code', 'period_end']);
            $table->index(['filing_id', 'metric_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_facts');
        Schema::dropIfExists('filings');
    }
};
