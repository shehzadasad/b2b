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
        if (!Schema::connection('third_db')->hasTable('odoo_vendors')) {
            Schema::connection('third_db')->create('odoo_vendors', function (Blueprint $table) {
                $table->id();
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->string('odoo_id');
                $table->string('name')->nullable();
                $table->string('timezone')->nullable();
                $table->string('email')->nullable();
                $table->string('company_type')->nullable();
                $table->longText('json_data')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('third_db')->dropIfExists('odoo_vendors');
    }
};
