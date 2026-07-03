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
            if (!Schema::hasColumn('onboarding_processes','email_send_at')) {
                $table->dateTime('email_send_at')->nullable();
            }
            if (!Schema::hasColumn('onboarding_processes','number_email_sends')) {
                $table->tinyInteger('number_email_sends')->default(0)->nullable();
            }
            if (!Schema::hasColumn('onboarding_processes','is_email_verified')) {
                $table->tinyInteger('is_email_verified')->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('onboarding_processes', function (Blueprint $table) {
            $table->dropColumn('email_send_at','number_email_sends','is_email_verified');
        });
    }
};
