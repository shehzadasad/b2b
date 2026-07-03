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
        Schema::table('merchant_transfers', function (Blueprint $table) {
            $table->string('oatfi_invoice_loan_details_id')->nullable()->change();
            $table->string('transaction_fee')->nullable();
            $table->string('transaction_total_amount')->nullable();
            $table->string('deposit_id')->nullable();

            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('merchant_transfers', function (Blueprint $table) {
            $table->dropColumn('transaction_fee');
            $table->dropColumn('transaction_total_amount');
            $table->dropColumn('deposit_id');
            $table->dropSoftDeletes();
        });
    }
};
