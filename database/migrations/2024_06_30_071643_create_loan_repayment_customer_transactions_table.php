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
        Schema::create('loan_repayment_customer_transactions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('invoice_id');
            $table->bigInteger('customer_company_id');
            $table->bigInteger('customer_user_id');
            $table->string('oatfi_loan_id');
            $table->string('trans_id');
            $table->string('amount');
            $table->string('status')->default('processing');
            $table->string('payment_method')->default('Manual ACH');
            $table->text('trans_json')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::dropIfExists('repayment_customer_loan_q_p_stripe_transactions');
    }

    /**F
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_repayment_customer_transactions');
    }
};
