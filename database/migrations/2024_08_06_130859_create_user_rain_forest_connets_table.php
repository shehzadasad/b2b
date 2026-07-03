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

        Schema::create('user_rain_forest_connects', function (Blueprint $table) {
            $table->id();
            $table->string('rain_forest_merchant_id')->index('rain_forest_merchant_id');
            $table->string('rain_forest_session_key')->nullable()->index('rain_forest_session_key');
            $table->string('rain_forest_merchant_application_id')->nullable()->index('rain_forest_merchant_application_id');
            $table->string('rain_forest_merchant_status')->nullable()->index('rain_forest_merchant_status');
            $table->string('rain_forest_merchant_application_status')->nullable()->index('rain_forest_merchant_application_status');
            $table->string('application_json')->nullable()->index('application_json');
            $table->bigInteger('user_id')->unsigned();
            $table->bigInteger('company_id')->unsigned();
            $table->tinyInteger('status')->default(1)->comment('1=>Active, 0=>Inactive');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_rain_forest_connects');
    }
};
