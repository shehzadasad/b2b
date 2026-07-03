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
        Schema::create('quickbook_invoice_responses_log', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('system_invoice_id');
            $table->string('quickbook_invoice_id');
            $table->longText('quickbook_json_response');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_invoice_responses_log');
    }
};
