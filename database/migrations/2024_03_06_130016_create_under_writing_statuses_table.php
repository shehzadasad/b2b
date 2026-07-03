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
        Schema::create('under_writing_statuses', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('creditLimit_cents')->nullable();
            $table->string('businessExternalId')->nullable();
            $table->boolean('supplementalDataRequested')->default(false);
            $table->string('availableToAccelerate_cents')->nullable();
            $table->string('accelerationFee')->nullable();
            $table->string('availableToFactor_cents')->nullable();
            $table->string('availableDeferralAmount')->nullable();
            $table->string('status',25)->nullable();
            $table->string('message')->nullable();
            $table->string('adverseAction')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('under_writing_statuses');
    }
};
