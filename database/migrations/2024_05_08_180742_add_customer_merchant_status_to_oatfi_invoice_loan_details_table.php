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
           $table->string('customer_status',50)->default('Financed');
           $table->string('merchant_status',50)->default('Payment Processing');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oatfi_invoice_loan_details', function (Blueprint $table) {
            $table->dropColumn('customer_status','merchant_status');
        });
    }
};
