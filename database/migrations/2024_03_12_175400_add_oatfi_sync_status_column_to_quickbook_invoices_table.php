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
        Schema::table('quickbook_invoices', function (Blueprint $table) {
            $table->tinyInteger('oatfi_sync_status')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quickbook_invoices', function (Blueprint $table) {
            $table->dropColumn('oatfi_sync_status');
        });
    }
};
