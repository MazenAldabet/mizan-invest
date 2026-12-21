<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issuers', function (Blueprint $table) {
            $table->string('sic_code', 4)->nullable()->index();
            $table->string('sic_description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('issuers', function (Blueprint $table) {
            $table->dropIndex(['sic_code']);
            $table->dropColumn(['sic_code', 'sic_description']);
        });
    }
};
