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
        Schema::connection('second_db')->create('quickbook_items', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_item_id')->nullable();
            $table->string('name')->nullable();
            $table->string('sku')->nullable();
            $table->longText('description')->nullable();
            $table->string('status')->nullable();
            $table->string('unit_price')->nullable();
            $table->string('type')->nullable();
            $table->string('payment_method_ref')->nullable();
            $table->string('income_account_ref')->nullable();
            $table->string('purchase_cost')->nullable();
            $table->string('expense_account_ref')->nullable();
            $table->string('asset_account_ref')->nullable();
            $table->boolean('trackQty')->default(0);
            $table->string('QtyOnHand')->nullable();
            $table->string('InvStartDate')->nullable();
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
        Schema::dropIfExists('quickbook_items');
    }
};
