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
        Schema::table('oatfi_user_invoice_details', function (Blueprint $table) {
            $table->bigInteger('merchant_company_id')->nullable();
            $table->bigInteger('customer_company_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oatfi_user_invoice_details', function (Blueprint $table) {
            $table->dropColumn('merchant_company_id','customer_company_id');
        });
    }
};
