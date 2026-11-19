<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_itineraries', function (Blueprint $table) {
            $table->jsonb('booking_options')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('flight_itineraries', function (Blueprint $table) {
            $table->dropColumn('booking_options');
        });
    }
};
