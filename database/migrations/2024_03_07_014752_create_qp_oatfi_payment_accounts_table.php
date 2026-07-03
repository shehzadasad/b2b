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
        Schema::create('qp_oatfi_payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('oatfi_payment_method_id');
            $table->string('payment_type')->default('FUNDING');
            $table->string('account_type')->default('STRIPE');
            $table->enum('source',array('Funding','Repayment'))->default('Funding');
            $table->text('json_response')->nullable();
            $table->tinyInteger('is_production')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_oatfi_payment_accounts');
    }
};
