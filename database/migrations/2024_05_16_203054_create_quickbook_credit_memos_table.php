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
        Schema::connection('second_db')->create('quickbook_credit_memos', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_cm_id');
            $table->string('doc_number');
            $table->string('txn_date')->nullable();
            $table->string('currency_ref')->nullable();
            $table->string('customer_ref')->nullable();
            $table->string('bill_email')->nullable();
            $table->string('payment_method_ref')->nullable();
            $table->string('payment_ref_number')->nullable();
            $table->string('remaining_credit')->nullable();
            $table->string('total_amount')->nullable();
            $table->longText('customer_memo')->nullable();
            $table->string('qb_created_time')->nullable();
            $table->longText('json_response');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_credit_memos');
    }
};
