<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_searches', function (Blueprint $table) {
            $table->unsignedSmallInteger('daily_request_limit')->nullable()->after('preferred_booking_provider');
            $table->unsignedSmallInteger('consecutive_failures')->default(0)->after('daily_request_limit');
        });

        Schema::table('provider_api_usages', function (Blueprint $table) {
            $table->foreignUuid('flight_search_id')->nullable()->after('monitoring_run_id')->constrained()->nullOnDelete();
            $table->char('origin_iata', 3)->nullable()->after('flight_search_id');
            $table->index(['flight_search_id', 'requested_at']);
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('jobs');

        Schema::table('provider_api_usages', function (Blueprint $table) {
            $table->dropIndex(['flight_search_id', 'requested_at']);
            $table->dropConstrainedForeignId('flight_search_id');
            $table->dropColumn('origin_iata');
        });

        Schema::table('flight_searches', function (Blueprint $table) {
            $table->dropColumn(['daily_request_limit', 'consecutive_failures']);
        });
    }
};
