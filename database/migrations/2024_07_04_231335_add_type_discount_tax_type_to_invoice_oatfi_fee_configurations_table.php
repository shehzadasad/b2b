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
        Schema::table('invoice_oatfi_fee_configurations', function (Blueprint $table) {
            $table->string('applied_as')->default('$');
            $table->string('value')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_oatfi_fee_configurations', function (Blueprint $table) {
            $table->dropColumn('applied_as');
            $table->dropColumn('value');
        });
    }
};
