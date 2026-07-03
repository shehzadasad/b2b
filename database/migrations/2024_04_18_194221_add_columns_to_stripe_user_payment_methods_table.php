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
        Schema::table('stripe_user_payment_methods', function (Blueprint $table) {
            $table->string('last4')->nullable();
            $table->string('expiry')->nullable();
            $table->string('card_brand')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stripe_user_payment_methods', function (Blueprint $table) {
            //
        });
    }
};
