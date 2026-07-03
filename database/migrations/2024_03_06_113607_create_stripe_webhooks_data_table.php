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
        Schema::create('stripe_webhooks_data', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_event_id')->nullable();
            $table->string('stripe_account_id')->nullable();
            $table->string('stripe_data_object')->nullable();
            $table->string('webhook_type')->nullable();
            $table->longText('json_data');
            $table->timestamp('stripe_created_timestamp')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stripe_webhooks_data');
    }
};
