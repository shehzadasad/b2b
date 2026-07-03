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
            $table->enum('stripe_onboarding_status',['PENDING','COMPLETED'])->default('PENDING');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_stripe_account_details', function (Blueprint $table) {
            $table->dropColumn('stripe_onboarding_status');
        });
    }
};
