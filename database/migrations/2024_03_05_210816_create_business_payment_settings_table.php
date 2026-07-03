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
        Schema::create('business_payment_settings', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('oatfi_business_external_id');
            $table->string('type')->default('STRIPE');
            $table->string('oatfi_payment_setting_id');
            $table->string('stripe_account_id')->nullable();
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_pm_id')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_payment_settings');
    }
};
