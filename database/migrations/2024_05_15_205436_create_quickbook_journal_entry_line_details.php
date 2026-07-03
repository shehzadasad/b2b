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
        Schema::connection('second_db')->create('quickbook_journal_entry_line_details', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('qb_journal_id');
            $table->string('qb_journal_line_id');
            $table->string('line_num')->nullable();
            $table->longText('description')->nullable();
            $table->string('amount')->nullable();
            $table->string('posting_type')->nullable();
            $table->string('account_ref')->nullable();
            $table->longText('json_response');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbook_journal_entry_line_details');
    }
};
