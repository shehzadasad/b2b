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
        Schema::connection('second_db')->table('quickbook_tax_codes', function (Blueprint $table) {
            $table->boolean('tax_active_state')->default(true)->after('tax_percentage');
            $table->boolean('tax_hidden_state')->default(false); 
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('second_db')->table('quickbook_tax_codes', function (Blueprint $table) {
            $table->dropColumn(['tax_active_state', 'tax_hidden_state']);
        });
    }
};
