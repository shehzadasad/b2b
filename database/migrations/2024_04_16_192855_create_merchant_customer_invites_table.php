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
        Schema::create('merchant_customer_invites', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('merchant_user_id');
            $table->bigInteger('customer_user_id')->nullable();
            $table->string('email');
            $table->text('email_body')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('merchant_customer_invites');
    }
};
