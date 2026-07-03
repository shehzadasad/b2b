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
        Schema::create('stripe_user_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('stripe_customer_id');
            $table->string('stripe_token_id');
            $table->string('stripe_payment_method');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stripe_user_payment_methods');
    }
};
