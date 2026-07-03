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
            $table->string('payment_offer')->nullable();
            $table->text('financing_terms')->nullable();
            $table->bigInteger('financing_fees')->nullable();
            $table->string('direct_pay')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('second_db')->table('quickbook_invoices', function (Blueprint $table) {
            $table->dropColumn(['payment_offer', 'financing_terms', 'financing_fees','direct_pay']);
        });
    }
};
