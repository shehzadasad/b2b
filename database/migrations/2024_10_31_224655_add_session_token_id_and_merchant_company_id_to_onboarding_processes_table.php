<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('onboarding_processes', function (Blueprint $table) {
            $table->unsignedBigInteger('api_token_session_id')->nullable();
            $table->unsignedBigInteger('merchant_company_id')->nullable();
            $table->uuid('uuid')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('onboarding_processes', function (Blueprint $table) {
            $table->dropColumn('api_token_session_id');
            $table->dropColumn('merchant_company_id');
            $table->dropColumn('uuid');
        });
    }
};
