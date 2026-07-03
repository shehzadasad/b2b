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
        Schema::table('user_plaid_accounts', function (Blueprint $table) {
            $table->string('plaid_account_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_plaid_accounts', function (Blueprint $table) {
            $table->dropColumn('plaid_account_id');
        });
    }
};
