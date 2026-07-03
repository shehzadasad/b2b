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
        Schema::create('merchant_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_id');
            $table->string('oatfi_invoice_loan_details_id');
            $table->string('merchant_user_id');
            $table->string('customer_user_id');
            $table->string('stripe_transfer_id');
            $table->string('amount')->comment('in cents');
            $table->string('created');
            $table->text('json_data');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('merchant_transfers');
    }
};
