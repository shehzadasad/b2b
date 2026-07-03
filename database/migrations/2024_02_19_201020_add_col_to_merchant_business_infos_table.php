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
        Schema::table('user_business_infos', function (Blueprint $table) {
            $table->string('start_month')->nullable();
            $table->string('start_year')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('annual_revenue')->nullable();
            $table->string('avg_monthly_spend')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_business_infos', function (Blueprint $table) {
            $table->dropColumn('start_month','start_year','tax_id','annual_revenue');
        });
    }
};
