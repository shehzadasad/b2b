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
            $table->string('payment_link')->nullable();
            $table->string('invoice_origin')->default('harvv');
            $table->string('invoice_destination')->default('harvv');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment_link')->nullable();
            $table->string('invoice_origin')->default('harvv');
            $table->string('invoice_destination')->default('harvv');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pending_invoices', function (Blueprint $table) {
            $table->dropColumn('payment_link');
            $table->dropColumn('invoice_origin');
            $table->dropColumn('invoice_destination');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('payment_link');
            $table->dropColumn('invoice_origin');
            $table->dropColumn('invoice_destination');
        });
    }
};
