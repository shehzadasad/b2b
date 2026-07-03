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
        Schema::create('quickbook_web_hooks', function (Blueprint $table) {
            $table->id();
            $table->string('model_id')->nullable();
            $table->string('model')->nullable();
            $table->string('type')->nullable();
            $table->text('webhook_data');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_web_hooks');
    }
};
