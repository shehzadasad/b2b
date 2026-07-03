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
        Schema::table('quickbook_invoice_responses_log', function (Blueprint $table) {
            $table->bigInteger('system_invoice_id');
            $table->string('quickbook_invoice_id');
            $table->longText('quickbook_json_response');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quickbook_invoice_responses_log', function (Blueprint $table) {
            $table->dropColumn('system_invoice_id','quickbook_invoice_id','quickbook_json_response');
        });
    }
};
