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
        Schema::table('merchant_transfers', function (Blueprint $table) {
            if (Schema::hasColumn('merchant_transfers', 'stripe_transfer_id')) {
                $table->dropColumn('stripe_transfer_id');
            }
            if (Schema::hasColumn('merchant_transfers', 'created')) {
                $table->dropColumn('created');
            }
             $table->bigInteger('merchant_company_id')->nullable();
             $table->bigInteger('customer_company_id')->nullable();
             $table->string('transfer_through',50)->default('manual');
             $table->string('transaction_id')->nullable();
             $table->dateTime('transaction_date')->nullable();
            $table->text('json_data')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('merchant_transfers', function (Blueprint $table) {
           $table->dropColumn('merchant_company_id','customer_company_id','transfer_through','transaction_id','transaction_date');
        });
    }
};
