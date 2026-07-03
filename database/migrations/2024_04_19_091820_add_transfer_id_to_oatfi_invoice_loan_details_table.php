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
        Schema::table('oatfi_invoice_loan_details', function (Blueprint $table) {
            $table->string('transferId')->nullable();
            $table->text('loan_json')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oatfi_invoice_loan_details', function (Blueprint $table) {
            $table->dropColumn('transferId');
            $table->dropColumn('loan_json');
        });
    }
};
