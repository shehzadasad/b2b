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
            // Check if the column already exists before adding it
            if (!Schema::hasColumn('quickbook_invoices', 'oatfi_sync_status')) {
                $table->tinyInteger('oatfi_sync_status')->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quickbook_invoices', function (Blueprint $table) {
            // Drop the column if it exists
            if (Schema::hasColumn('quickbook_invoices', 'oatfi_sync_status')) {
                $table->dropColumn('oatfi_sync_status');
            }
        });
    }
};
