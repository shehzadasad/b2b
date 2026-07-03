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
        Schema::table('user_plaid_connects', function (Blueprint $table) {
            $table->tinyInteger('is_valid')->default(1);
            $table->text('webhook_json')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_plaid_connects', function (Blueprint $table) {
           $table->dropColumn('is_valid','webhook_json');
        });
    }
};
