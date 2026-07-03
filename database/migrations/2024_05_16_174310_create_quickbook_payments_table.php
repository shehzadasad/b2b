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
        if (!Schema::connection('second_db')->hasTable('quickbook_payments')) {

            Schema::connection('second_db')->create('quickbook_payments', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('user_id');
                $table->string('qb_payment_id');
                $table->string('doc_number');
                $table->string('txn_date')->nullable();
                $table->string('currency_ref')->nullable();
                $table->string('customer_ref')->nullable();
                $table->string('deposit_to_account_ref')->nullable();
                $table->string('payment_method_ref')->nullable();
                $table->string('payment_ref_number')->nullable();
                $table->string('total_amount')->nullable();
                $table->boolean('process_payment')->nullable();
                $table->string('qb_created_time')->nullable();
                $table->longText('json_response');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_payments');
    }
};
