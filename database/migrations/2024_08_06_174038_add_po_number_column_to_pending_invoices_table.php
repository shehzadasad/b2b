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
            $table->string('po_number')->nullable();
            $table->integer('lead_time')->nullable();
            $table->string('lead_time_unit')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pending_invoices', function (Blueprint $table) {
            $table->dropColumn('po_number','lead_time','lead_time_unit');
        });
    }
};
