<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->rememberToken();
            $t->timestampsTz();
        });
        Schema::create('flight_searches', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->char('destination_iata', 3);
            $t->string('trip_type');
            $t->string('date_mode');
            $t->date('departure_date')->nullable();
            $t->date('departure_month')->nullable();
            $t->date('return_date')->nullable();
            $t->unsignedSmallInteger('min_stay_days')->nullable();
            $t->unsignedSmallInteger('max_stay_days')->nullable();
            $t->unsignedSmallInteger('passengers')->default(1);
            $t->unsignedSmallInteger('max_stops')->nullable();
            $t->decimal('target_price_brl', 12, 2)->nullable();
            $t->decimal('drop_threshold_pct', 5, 2)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestampTz('archived_at')->nullable();
            $t->timestampsTz();
            $t->index(['is_active', 'archived_at']);
        });
        Schema::create('flight_search_origins', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('flight_search_id')->constrained()->cascadeOnDelete();
            $t->char('origin_iata', 3);
            $t->timestampsTz();
            $t->unique(['flight_search_id', 'origin_iata']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_search_origins');
        Schema::dropIfExists('flight_searches');
        Schema::dropIfExists('users');
    }
};
