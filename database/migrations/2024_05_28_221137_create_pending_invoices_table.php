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
        Schema::create('pending_invoices', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('merchant_user_id');
            $table->bigInteger('merchant_company_id');
            $table->bigInteger('customer_company_id')->nullable();
            $table->bigInteger('customer_user_id')->nullable();
            $table->string('customer_email');
            $table->text('json_data')->nullable();
            $table->string('status',20)->default('pending');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pending_invoices');
    }
};
