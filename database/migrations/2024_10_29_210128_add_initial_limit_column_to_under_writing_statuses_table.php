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
        Schema::table('under_writing_statuses', function (Blueprint $table) {
            $table->string('initialLimit_cents')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('under_writing_statuses', function (Blueprint $table) {
            $table->dropColumn('initialLimit_cents');
        });
    }
};
