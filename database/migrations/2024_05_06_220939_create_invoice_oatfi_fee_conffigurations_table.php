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
        Schema::create('invoice_oatfi_fee_configurations', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('invoice_id');
            $table->string('title')->default('loan fee');
            $table->string('amount')->default(0);
            $table->string('type')->default('customer_fee')->comment('its can be customer or merchant fee/tax/discount');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_oatfi_fee_configurations');
    }
};
