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
        Schema::connection('third_db')->create('odoo_taxes', function (Blueprint $table) {
            $table->id();
            $table->string('odoo_id')->nullable();
            $table->string('user_id')->nullable();
            $table->string('company_id')->nullable();
            $table->string('name')->nullable();
            $table->string('amount')->nullable();
            $table->string('amount_type')->nullable();
            $table->string('json_data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('third_db')->dropIfExists('odoo_taxes');
    }
};
