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
        Schema::connection('third_db')->create('odoo_invoices', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable();
            $table->string('odoo_invoice_id');
            $table->string('txn_date')->nullable();
            $table->string('due_date')->nullable();
            $table->string('currency')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('oatfi_id')->nullable();
            $table->longText('oatfi_json_response')->nullable();
            $table->longText('json_data')->nullable();
            $table->string('status')->nullable();
            $table->string('payment_status')->nullable();
            $table->string('payment_date')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('total_amount')->nullable();
            $table->integer('merchant_company_id')->nullable();
            $table->integer('customer_company_id')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('odoo_invoices');
    }
};
