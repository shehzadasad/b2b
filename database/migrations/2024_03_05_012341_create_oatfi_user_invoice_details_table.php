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
        Schema::create('oatfi_user_invoice_details', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('merchant_user_id');
            $table->bigInteger('customer_user_id');
            $table->bigInteger('invoice_id');
            $table->dateTime('repayment_date')->nullable();
            $table->tinyInteger('duration_days')->nullable();
            $table->string('oatfi_id')->nullable();
            $table->text('json_response')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oatfi_user_invoice_details');
    }
};
