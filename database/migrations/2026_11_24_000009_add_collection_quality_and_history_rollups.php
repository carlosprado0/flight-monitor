<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_searches', function (Blueprint $table) {
            $table->string('collection_strategy')->default('standard')->after('daily_request_limit');
            $table->index(['is_active', 'archived_at', 'collection_strategy']);
        });

        Schema::table('api_budgets', function (Blueprint $table) {
            $table->unsignedInteger('provider_reported_consumed')->nullable()->after('requests_consumed');
            $table->timestampTz('provider_reported_at')->nullable()->after('provider_reported_consumed');
        });

        Schema::create('flight_price_daily_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('flight_search_result_id')->constrained()->cascadeOnDelete();
            $table->date('observed_on');
            $table->decimal('lowest_price_brl', 12, 2);
            $table->decimal('highest_price_brl', 12, 2);
            $table->decimal('average_price_brl', 12, 2);
            $table->unsignedInteger('observations_count');
            $table->timestampsTz();
            $table->unique(['flight_search_result_id', 'observed_on'], 'flight_price_daily_result_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_price_daily_summaries');

        Schema::table('api_budgets', function (Blueprint $table) {
            $table->dropColumn(['provider_reported_consumed', 'provider_reported_at']);
        });

        Schema::table('flight_searches', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'archived_at', 'collection_strategy']);
            $table->dropColumn('collection_strategy');
        });
    }
};
