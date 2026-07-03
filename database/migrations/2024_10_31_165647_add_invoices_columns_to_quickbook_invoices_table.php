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
        Schema::connection('second_db')->table('quickbook_invoices', function (Blueprint $table) {
            $table->string('qb_invoice_status')->nullable();
            $table->unsignedBigInteger('harvv_invoice_id')->nullable();
            $table->string('harvv_invoice_type')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('second_db')->table('quickbook_invoices', function (Blueprint $table) {
            $table->dropColumn(['qb_invoice_status', 'harvv_invoice_id', 'harvv_invoice_type']); 
        });
    }
};
