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
        Schema::create('oatfi_invoice_loan_details', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('invoice_id');
            $table->string('businessExternalId');
            $table->string('loanId');
            $table->string('amount');
            $table->string('availableCredit');
            $table->string('type');
            $table->string('dueDate')->nullable();
            $table->string('originalPrincipalBalance')->nullable();
            $table->string('drawDate')->nullable();
            $table->string('repaidAmount')->nullable();
            $table->string('paymentMethodId')->nullable();
            $table->string('outstandingBalance_principalBalance')->nullable();
            $table->string('outstandingBalance_feeBalance')->nullable();
            $table->string('outstandingBalance_totalBalance')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oatfi_invoice_loan_details');
    }
};
