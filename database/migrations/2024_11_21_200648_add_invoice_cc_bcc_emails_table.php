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
        Schema::create('cc_bcc_emails', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('merchant_company_id');
            $table->bigInteger('customer_company_id')->nullable();
            $table->text('json_data')->nullable();
            $table->string('type')->comment('cc,bcc');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cc_bcc_emails');
    }
};
