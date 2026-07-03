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
        Schema::connection('api_db')->create('api_session_token_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id');
            $table->foreignId('api_token_session_id');
            $table->string('api')->nullable();
            $table->string('method')->nullable();
            $table->string('path')->nullable();
            $table->text('headers')->nullable();
            $table->text('payload')->nullable();
            $table->text('response')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->boolean('is_successful')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('api_db')->dropIfExists('api_session_token_requests');
    }
};
