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
        Schema::table('invoices', function (Blueprint $table) {
            DB::statement("ALTER TABLE invoices MODIFY customer_status ENUM('PENDING', 'PAID') DEFAULT 'PENDING'");
            DB::statement("ALTER TABLE invoices MODIFY merchant_status ENUM('PENDING', 'PAID_BY_CUSTOMER', 'SETTLED') DEFAULT 'PENDING'");

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('customer_status');
            $table->dropColumn('merchant_status');
        });
    }
};
