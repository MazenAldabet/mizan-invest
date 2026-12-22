<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_id')->constrained();
            $table->string('strategy', 10);
            $table->string('method', 50);
            $table->string('policy', 100);
            $table->date('signal_date');
            $table->date('price_date');
            $table->timestampTz('published_at');
            $table->decimal('score', 12, 8);
            $table->decimal('price', 28, 8);
            $table->boolean('qualifies');
            $table->json('evidence');
            $table->json('result');
            $table->unique(['security_id', 'strategy', 'method', 'policy', 'price_date']);
            $table->index(['policy', 'strategy', 'signal_date']);
        });
        Schema::create('recommendation_outcomes', function (Blueprint $table) {
            $table->foreignId('stock_recommendation_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->json('result');
            $table->json('price_ids');
            $table->timestampTz('evaluated_at');
        });
        Schema::create('recommendation_backtests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('policy', 100);
            $table->string('strategy', 10);
            $table->date('from_date');
            $table->date('to_date');
            $table->date('through_date');
            $table->string('status', 20);
            $table->json('result')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('recommendation_explanations', function (Blueprint $table) {
            $table->foreignId('stock_recommendation_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('model');
            $table->json('result');
            $table->timestampTz('generated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_explanations');
        Schema::dropIfExists('recommendation_backtests');
        Schema::dropIfExists('recommendation_outcomes');
        Schema::dropIfExists('stock_recommendations');
    }
};
