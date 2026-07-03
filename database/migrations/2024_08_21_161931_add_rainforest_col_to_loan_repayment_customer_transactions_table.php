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
        Schema::table('loan_repayment_customer_transactions', function (Blueprint $table) {
            $table->string('rainforest_config_id')->nullable();
            $table->string('rainforest_idempotency_key')->nullable();
            $table->string('rainforest_session_id')->nullable();
            $table->string('rainforest_payin_id')->nullable();
            $table->string('oatfi_loan_id')->nullable()->change();
            $table->string('trans_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loan_repayment_customer_transactions', function (Blueprint $table) {
            $table->dropColumn('rainforest_config_id');
            $table->dropColumn('rainforest_idempotency_key');
            $table->dropColumn('rainforest_session_id');
            $table->dropColumn('rainforest_payin_id');
        });
    }
};
