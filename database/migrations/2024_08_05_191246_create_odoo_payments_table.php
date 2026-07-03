<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::connection('third_db')->hasTable('odoo_payments')) {
            Schema::connection('third_db')->create('odoo_payments', function (Blueprint $table) {
                $table->id();
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->string('odoo_id');
                $table->string('name')->nullable();
                $table->string('date')->nullable();
                $table->string('amount')->nullable();
                $table->string('payment_type')->nullable();
                $table->string('partner_id')->nullable();
                $table->string('journal_id')->nullable();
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
        Schema::connection('third_db')->dropIfExists('odoo_payments');
    }
};
