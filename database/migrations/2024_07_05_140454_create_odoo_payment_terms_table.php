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
        Schema::connection('third_db')->create('odoo_payment_terms', function (Blueprint $table) {
            $table->id();
            $table->string('odoo_id')->nullable();
            $table->string('user_id')->nullable();
            $table->string('company_id')->nullable();
            $table->string('name')->nullable();
            $table->longText('notes')->nullable();
            $table->string('display_name')->nullable();
            $table->string('create_date')->nullable();
            $table->string('discount_days')->nullable();
            $table->string('discount_percentage')->nullable();
            $table->longText('json_data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('third_db')->dropIfExists('odoo_payment_terms');
    }
};
