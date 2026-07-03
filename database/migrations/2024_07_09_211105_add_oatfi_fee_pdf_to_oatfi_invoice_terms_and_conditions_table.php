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
        Schema::table('oatfi_invoice_terms_and_conditions', function (Blueprint $table) {
            $table->string('oatfi_fee_pdf_invoice')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oatfi_invoice_terms_and_conditions', function (Blueprint $table) {
            $table->dropColumn('oatfi_fee_pdf_invoice');
        });
    }
};
