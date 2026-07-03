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
        Schema::create('customer_invite_merchants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_user_id');
            $table->foreignId('merchant_user_id')->nullable();
            $table->foreignId('customer_company_id');
            $table->foreignId('merchant_company_id')->nullable();
            $table->tinyInteger('is_merchant_exist')->default(0);
            $table->string('status',40)->default('pending');
            $table->string('invite_token', 100)->nullable();
            $table->string('email');
            $table->string('first_name');
            $table->string('last_name');
            $table->text('json_data')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_invite_merchants');
    }
};
