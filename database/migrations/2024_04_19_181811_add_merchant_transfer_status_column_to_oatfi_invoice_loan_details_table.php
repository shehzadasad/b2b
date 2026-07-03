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
            $table->boolean('merchant_transfer_fund_status')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oatfi_invoice_loan_details', function (Blueprint $table) {
            $table->dropColumn('merchant_transfer_fund_status');
        });
    }
};
