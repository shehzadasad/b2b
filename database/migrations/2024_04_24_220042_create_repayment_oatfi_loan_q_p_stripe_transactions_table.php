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
        Schema::create('repayment_oatfi_loan_q_p_stripe_transactions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('invoice_id');
            $table->bigInteger('oatfi_invoice_loan_detail_id');
            $table->string('stripe_transfer_id')->nullable();
            $table->string('object')->nullable();
            $table->string('amount')->nullable();
            $table->string('currency')->nullable();
            $table->string('balance_transaction')->nullable();
            $table->string('destination')->nullable();
            $table->string('destination_payment')->nullable();
            $table->string('transfer_group')->nullable();
            $table->string('status')->nullable();
            $table->text('json_data')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repayment_oatfi_loan_q_p_stripe_transactions');
    }
};
