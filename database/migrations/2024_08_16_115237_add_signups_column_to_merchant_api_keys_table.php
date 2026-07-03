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
        Schema::table('merchant_api_keys', function (Blueprint $table) {
            $table->integer('signups_initiated')->nullable()->default(0);
            $table->integer('signups_completed')->nullable()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('merchant_api_keys', function (Blueprint $table) {
            $table->dropColumn('signups_initiated','signups_completed');
        });
    }
};
