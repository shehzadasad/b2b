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
        Schema::connection('second_db')->create('quickbook_vendors', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_vendor_id');
            $table->string('full_name')->nullable();
            $table->string('qb_status');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('balance')->nullable();
            $table->string('currency_ref')->nullable();
            $table->string('acct_num')->nullable();
            $table->string('qb_created_time')->nullable();
            $table->string('company_name')->nullable();
            $table->longText('json_response');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('second_db')->dropIfExists('quickbook_vendors');
    }
};
