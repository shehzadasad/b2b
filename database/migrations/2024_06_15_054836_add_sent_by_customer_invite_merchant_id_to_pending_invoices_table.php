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
        Schema::table('pending_invoices', function (Blueprint $table) {
            $table->string('sent_by')->default('merchant');
            $table->bigInteger('customer_invite_merchant_id')->nullable();
            $table->bigInteger('merchant_user_id')->nullable()->change();;
            $table->bigInteger('merchant_company_id')->nullable()->change();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pending_invoices', function (Blueprint $table) {
            $table->dropColumn('sent_by', 'customer_invite_merchant_id');
        });
    }
};
