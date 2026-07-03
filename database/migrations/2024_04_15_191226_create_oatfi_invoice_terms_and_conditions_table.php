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
        Schema::create('oatfi_invoice_terms_and_conditions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('invoice_id');
            $table->bigInteger('oatfi_user_invoice_detail_id');
            $table->string('externalId');
            $table->string('dueDate')->nullable();
            $table->string('invoiceAmount')->nullable();
            $table->string('principalAmount')->nullable();
            $table->string('feeAmount')->nullable();
            $table->string('totalAmount')->nullable();
            $table->string('termsLink')->nullable();
            $table->string('loanDueDate')->nullable();
            $table->text('json_response')->nullable();
            $table->enum('status',array('pending','accepted','rejected','inprogress','completed'))->default("pending");
            $table->tinyInteger('run_by_cron')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oatfi_invoice_terms_and_conditions');
    }
};
