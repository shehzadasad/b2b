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
        Schema::connection('second_db')->create('quickbook_tax_codes', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_tax_id')->nullable();
            $table->string('name')->nullable();
            $table->longText('description')->nullable();
            $table->boolean('taxable')->default(0);
            $table->boolean('tax_group')->default(0);
            $table->longText('json_response');
            $table->string('qb_created_time')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_tax_codes');
    }
};
