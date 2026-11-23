<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_searches', function (Blueprint $table) {
            $table->string('preferred_booking_provider')->nullable();
        });

        Schema::table('flight_search_results', function (Blueprint $table) {
            $table->uuid('share_token')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('flight_search_results', function (Blueprint $table) {
            $table->dropUnique(['share_token']);
            $table->dropColumn('share_token');
        });

        Schema::table('flight_searches', function (Blueprint $table) {
            $table->dropColumn('preferred_booking_provider');
        });
    }
};
