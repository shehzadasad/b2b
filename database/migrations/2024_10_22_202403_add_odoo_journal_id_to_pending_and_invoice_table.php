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
        Schema::table('pending_invoices', function (Blueprint $table) {
            $table->bigInteger('odoo_journal_id')->nullable();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->bigInteger('odoo_journal_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pending_invoices', function (Blueprint $table) {
            $table->dropColumn('odoo_journal_id');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('odoo_journal_id');
        });

    }
};
