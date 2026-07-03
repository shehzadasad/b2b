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
        Schema::connection('second_db')->create('quickbook_reports', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_report_id');
            $table->string('accounting_method')->nullable();
            $table->string('report_type')->nullable();
            $table->longText('json_response');
            $table->string('qb_created_time')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_reports');
    }
};
