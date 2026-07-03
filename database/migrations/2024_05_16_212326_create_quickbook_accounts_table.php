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
        Schema::connection('second_db')->create('quickbook_accounts', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_account_id');
            $table->string('name')->nullable();
            $table->boolean('sub_account')->default(0);
            $table->string('fully_qualified_name')->nullable();
            $table->string('customer_ref')->nullable();
            $table->string('status')->nullable();
            $table->string('classification')->nullable();
            $table->string('account_type')->nullable();
            $table->string('account_sub_type')->nullable();
            $table->string('currency_ref')->nullable();
            $table->string('current_balance')->nullable();
            $table->string('current_balance_with_sub_accounts')->nullable();
            $table->string('qb_created_time')->nullable();
            $table->longText('json_response');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_accounts');
    }
};
