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
        Schema::create('quickbook_invoices', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->bigInteger('quickbook_invoice_id');
            $table->string('doc_number',50);
            $table->string('txn_date',50);
            $table->string('created_date',50);
            $table->string('due_date',50);
            $table->string('TotalAmt',50);
            $table->string('currency_ref',20);
            $table->string('customer_ref',20);
            $table->string('bill_email',50)->nullable();
            $table->longText('json_data');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_invoices');
    }
};
