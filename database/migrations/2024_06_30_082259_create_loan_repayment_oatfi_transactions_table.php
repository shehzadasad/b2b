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
        Schema::create('loan_repayment_oatfi_transactions', function (Blueprint $table) {
            $table->id();

            $table->bigInteger('invoice_id');
            $table->bigInteger('customer_company_id');
            $table->bigInteger('customer_user_id');
            $table->string('oatfi_loan_id');
            $table->bigInteger('oatfi_invoice_loan_detail_id');
            $table->string('trans_id');
            $table->string('amount');
            $table->string('currency')->nullable();
            $table->string('destination_acc_id')->nullable();
            $table->string('status')->default('processing');
            $table->string('payment_method')->default('Manual');
            $table->text('trans_json')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_repayment_oatfi_transactions');
    }
};
