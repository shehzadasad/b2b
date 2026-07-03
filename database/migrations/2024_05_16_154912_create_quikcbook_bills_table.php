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
        Schema::connection('second_db')->create('quickbook_bills', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_bill_id');
            $table->string('txn_date')->nullable();
            $table->string('currency_ref')->nullable();
            $table->string('vendor_ref')->nullable();
            $table->longText('private_note')->nullable();
            $table->string('ap_account_ref')->nullable();
            $table->string('total_amount')->nullable();
            $table->string('sales_term_ref')->nullable();
            $table->string('due_date')->nullable();
            $table->string('balance')->nullable();
            $table->longText('json_response');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quikcbook_bills');
    }
};
