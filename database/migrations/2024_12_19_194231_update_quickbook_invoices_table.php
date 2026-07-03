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
            $table->renameColumn('qb_invoice_status', 'email_status');
            $table->string('invoice_status')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('second_db')->table('quickbook_invoices', function (Blueprint $table) {
            $table->dropColumn('email_status');
            $table->dropColumn('invoice_status');
        });
    }
};
