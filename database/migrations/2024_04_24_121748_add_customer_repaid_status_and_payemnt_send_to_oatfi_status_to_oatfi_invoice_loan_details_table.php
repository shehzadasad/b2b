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
        Schema::table('oatfi_invoice_loan_details', function (Blueprint $table) {
            $table->tinyInteger('customer_repayment_status')->default(0);
            $table->tinyInteger('repayment_stripe_oatfi_status')->default(0);
            $table->tinyInteger('repayment_oatfi_status')->default(0);
            $table->string('repay_oatfi_paymentId')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oatfi_invoice_loan_details', function (Blueprint $table) {
            $table->dropColumn('customer_repayment_status');
            $table->dropColumn('repayment_stripe_oatfi_status');
            $table->dropColumn('repayment_oatfi_status');
            $table->dropColumn('repay_oatfi_paymentId');
        });
    }
};
