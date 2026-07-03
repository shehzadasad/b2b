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
        Schema::create('user_oatfi_connects', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('oatfi_business_id')->nullable();
            $table->longText('oatfi_business_json')->nullable();
            $table->longText('oatfi_response_json')->nullable();
            $table->tinyInteger("status")->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_oatfi_connects');
    }
};
