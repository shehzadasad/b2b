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
        Schema::connection('second_db')->table('quickbook_journal_entry_line_details', function (Blueprint $table) {
            if (!Schema::connection('second_db')->hasColumn('quickbook_journal_entry_line_details', 'merchant_company_id')) {
                $table->bigInteger('merchant_company_id')->nullable();
            }
            if (!Schema::connection('second_db')->hasColumn('quickbook_journal_entry_line_details', 'customer_company_id')) {
                $table->bigInteger('customer_company_id')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('second_db')->table('quickbook_journal_entry_line_details', function (Blueprint $table) {
            $table->dropColumn('merchant_company_id','customer_company_id');
        });
    }
};
