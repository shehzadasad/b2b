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
        Schema::table('user_rain_forest_connects', function (Blueprint $table) {
            $table->string('rain_forest_billing_profile_id')->nullable();
            $table->string('rain_forest_billing_profile_type')->nullable();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_rain_forest_connects', function (Blueprint $table) {
            $table->dropColumn('rain_forest_billing_profile_id');
            $table->dropColumn('rain_forest_billing_profile_type');
        });
    }
};
