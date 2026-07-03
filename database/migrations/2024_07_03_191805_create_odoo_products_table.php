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
        Schema::connection('third_db')->create('odoo_products', function (Blueprint $table) {
            $table->id();
            $table->string('odoo_id')->nullable();
            $table->string('name');
            $table->string('list_price')->nullable();
            $table->string('standard_price')->nullable();
            $table->string('type')->nullable();
            $table->longText('description')->nullable();
            $table->longText('json_data')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('third_db')->dropIfExists('odoo_products');
    }
};
