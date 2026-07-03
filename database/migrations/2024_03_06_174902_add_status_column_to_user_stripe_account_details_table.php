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
        Schema::table('user_stripe_account_details', function (Blueprint $table) {
            $table->tinyInteger('onboarding_status')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_stripe_account_details', function (Blueprint $table) {
            $table->dropColumn('onboarding_status');
        });
    }
};
