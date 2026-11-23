<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_searches', function (Blueprint $table) {
            $table->string('notification_preference')->default('all')->after('collection_strategy');
            $table->string('preferred_airline')->nullable()->after('preferred_booking_provider');
            $table->time('preferred_departure_from')->nullable();
            $table->time('preferred_departure_to')->nullable();
            $table->string('preferred_fare_type')->nullable();
        });
        Schema::table('flight_search_results', function (Blueprint $table) {
            $table->timestampTz('share_expires_at')->nullable()->after('share_token');
        });
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->unsignedTinyInteger('attempt_count')->default(0)->after('status');
            $table->timestampTz('next_retry_at')->nullable()->after('attempted_at');
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', fn (Blueprint $table) => $table->dropColumn(['attempt_count', 'next_retry_at']));
        Schema::table('flight_search_results', fn (Blueprint $table) => $table->dropColumn('share_expires_at'));
        Schema::table('flight_searches', fn (Blueprint $table) => $table->dropColumn(['notification_preference', 'preferred_airline', 'preferred_departure_from', 'preferred_departure_to', 'preferred_fare_type']));
    }
};
