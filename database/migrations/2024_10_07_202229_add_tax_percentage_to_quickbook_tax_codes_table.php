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
            $table->decimal('tax_percentage', 5, 2)->nullable()->after('tax_group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('second_db')->table('quickbook_tax_codes', function (Blueprint $table) {
            $table->dropColumn('tax_percentage');
        });
    }
};
