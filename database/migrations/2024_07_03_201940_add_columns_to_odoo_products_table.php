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
        Schema::connection('third_db')->table('odoo_products', function (Blueprint $table) {
            $table->string('user_id')->nullable()->after('id');
            $table->string('company_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('third_db')->table('odoo_products', function (Blueprint $table) {
            $table->dropColumn('user_id','company_id');
        });
    }
};
