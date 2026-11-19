<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitoring_runs', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('origin');
            $t->string('slot')->nullable()->unique();
            $t->timestampTz('started_at');
            $t->timestampTz('completed_at')->nullable();
            $t->string('status');
            $t->string('provider');
            $t->unsignedInteger('request_count')->default(0);
            $t->string('error_code')->nullable();
            $t->text('error_summary')->nullable();
            $t->jsonb('metrics')->nullable();
            $t->timestampsTz();
        });
        Schema::create('flight_itineraries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('provider');
            $t->string('provider_itinerary_id')->nullable();
            $t->string('fingerprint');
            $t->string('trip_type');
            $t->char('origin_iata', 3);
            $t->char('destination_iata', 3);
            $t->timestampTz('departure_at');
            $t->timestampTz('arrival_at')->nullable();
            $t->timestampTz('return_departure_at')->nullable();
            $t->jsonb('airline_codes')->nullable();
            $t->jsonb('segments')->nullable();
            $t->unsignedSmallInteger('stops')->default(0);
            $t->unsignedInteger('duration_minutes')->nullable();
            $t->jsonb('baggage')->nullable();
            $t->timestampTz('last_seen_at');
            $t->timestampsTz();
            $t->unique(['provider', 'fingerprint']);
            $t->index(['origin_iata', 'destination_iata', 'departure_at']);
        });
        Schema::create('flight_search_results', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('flight_search_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('flight_itinerary_id')->constrained()->cascadeOnDelete();
            $t->timestampTz('last_seen_at');
            $t->timestampsTz();
            $t->unique(['flight_search_id', 'flight_itinerary_id']);
        });
        Schema::create('flight_price_observations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('flight_search_result_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('monitoring_run_id')->constrained()->cascadeOnDelete();
            $t->timestampTz('observed_at')->nullable();
            $t->timestampTz('fetched_at');
            $t->decimal('total_price_original', 12, 2);
            $t->char('original_currency', 3);
            $t->decimal('total_price_brl', 12, 2)->nullable();
            $t->decimal('fx_rate', 16, 8)->nullable();
            $t->string('fx_source')->nullable();
            $t->timestampTz('fx_observed_at')->nullable();
            $t->boolean('is_estimate');
            $t->boolean('is_confirmed');
            $t->jsonb('raw_metadata')->nullable();
            $t->timestampsTz();
            $t->index(['flight_search_result_id', 'fetched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_price_observations');
        Schema::dropIfExists('flight_search_results');
        Schema::dropIfExists('flight_itineraries');
        Schema::dropIfExists('monitoring_runs');
    }
};
