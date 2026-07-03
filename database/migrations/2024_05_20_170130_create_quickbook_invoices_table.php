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
        Schema::connection('second_db')->create('quickbook_invoices', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->bigInteger('quickbook_invoice_id');
            $table->string('doc_number',50)->nullable();
            $table->string('txn_date',50)->nullable();
            $table->string('created_date',50)->nullable();
            $table->string('due_date',50)->nullable();
            $table->string('TotalAmt',50)->nullable();
            $table->string('currency_ref',20)->nullable();
            $table->string('customer_ref',20)->nullable();
            $table->string('bill_email',50)->nullable()->nullable();
            $table->tinyInteger('oatfi_sync_status')->default(0);
            $table->string('oatfi_id')->nullable();
            $table->longText('oatfi_json_response')->nullable();
            $table->longText('json_data')->nullable();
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
