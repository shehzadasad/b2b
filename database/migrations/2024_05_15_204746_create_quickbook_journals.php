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
        Schema::connection('second_db')->create('quickbook_journals', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_journal_id');
            $table->string('doc_number')->nullable();
            $table->string('txn_date')->nullable();
            $table->string('currency_ref')->nullable();
            $table->string('private_note')->nullable();
            $table->string('qb_created_time')->nullable();
            $table->string('total_amount')->nullable();
            $table->longText('json_response');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_journals');
    }
};
