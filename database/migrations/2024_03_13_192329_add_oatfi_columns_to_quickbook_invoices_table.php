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
            // Check if 'oatfi_id' column exists before adding
            if (!Schema::hasColumn('quickbook_invoices', 'oatfi_id')) {
                $table->string('oatfi_id');
            }

            // Check if 'json_data' column exists before adding
            if (!Schema::hasColumn('quickbook_invoices', 'json_data')) {
                $table->longText('json_data');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quickbook_invoices', function (Blueprint $table) {
            // Drop 'oatfi_id' column if it exists
            if (Schema::hasColumn('quickbook_invoices', 'oatfi_id')) {
                $table->dropColumn('oatfi_id');
            }

            // Drop 'json_data' column if it exists
            if (Schema::hasColumn('quickbook_invoices', 'json_data')) {
                $table->dropColumn('json_data');
            }
        });
    }
};
