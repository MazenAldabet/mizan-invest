<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issuers', function (Blueprint $table) {
            $table->id();
            $table->string('cik', 10)->unique();
            $table->string('legal_name');
            $table->timestamps();
        });

        Schema::create('securities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issuer_id')->constrained();
            $table->string('ticker', 20);
            $table->string('exchange', 30);
            $table->string('currency', 3)->default('USD');
            $table->boolean('active')->default(true);
            $table->string('source_url');
            $table->timestampTz('reference_known_at');
            $table->unique(['issuer_id', 'exchange', 'ticker']);
            $table->index(['ticker', 'active']);
            $table->timestamps();
        });

        Schema::create('price_bars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_id')->constrained();
            $table->date('session_date');
            $table->string('provider');
            $table->decimal('open', 28, 8);
            $table->decimal('high', 28, 8);
            $table->decimal('low', 28, 8);
            $table->decimal('close', 28, 8);
            $table->unsignedBigInteger('volume');
            $table->decimal('adjusted_close', 28, 8)->nullable();
            $table->decimal('dividend', 28, 8)->nullable();
            $table->decimal('split_factor', 18, 10)->nullable();
            $table->timestampTz('known_at');
            $table->string('source_url');
            $table->string('content_hash', 64);
            $table->unsignedInteger('revision');
            $table->index(['security_id', 'session_date', 'known_at']);
            $table->unique(['security_id', 'session_date', 'provider', 'revision']);
        });

        Schema::create('methodology_versions', function (Blueprint $table) {
            $table->id();
            $table->string('family');
            $table->string('version');
            $table->string('status')->default('draft');
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('effective_at')->nullable();
            $table->string('review_reference')->nullable();
            $table->unique(['family', 'version']);
        });

        Schema::create('sharia_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_id')->constrained();
            $table->foreignId('methodology_version_id')->constrained();
            $table->string('status');
            $table->timestampTz('evaluated_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('reviewed_at')->nullable();
            $table->string('review_reference')->nullable();
            $table->json('evidence');
            $table->index(['security_id', 'evaluated_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sharia_assessments');
        Schema::dropIfExists('methodology_versions');
        Schema::dropIfExists('price_bars');
        Schema::dropIfExists('securities');
        Schema::dropIfExists('issuers');
    }
};
