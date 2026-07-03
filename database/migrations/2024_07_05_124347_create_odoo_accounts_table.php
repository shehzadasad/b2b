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
        Schema::connection('third_db')->create('odoo_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('odoo_id')->nullable();
            $table->string('user_id')->nullable();
            $table->string('company_id')->nullable();
            $table->string('name')->nullable();
            $table->string('opening_debit')->nullable();
            $table->string('opening_credit')->nullable();
            $table->string('opening_balance')->nullable();
            $table->string('current_balance')->nullable();
            $table->string('display_name')->nullable();
            $table->string('create_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('third_db')->dropIfExists('odoo_accounts');
    }
};
