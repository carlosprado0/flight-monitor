<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_budgets', function (Blueprint $t) {
            $t->id();
            $t->string('provider');
            $t->date('effective_date');
            $t->unsignedInteger('requests_reserved')->default(0);
            $t->unsignedInteger('requests_consumed')->default(0);
            $t->unsignedInteger('configured_allowance');
            $t->timestampsTz();
            $t->unique(['provider', 'effective_date']);
        });
        Schema::create('provider_api_usages', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('provider');
            $t->string('request_category');
            $t->timestampTz('requested_at');
            $t->boolean('success_status')->nullable();
            $t->boolean('billable_assumed')->default(true);
            $t->unsignedInteger('reserved_units')->default(1);
            $t->unsignedInteger('units_reconciled')->default(0);
            $t->foreignUuid('monitoring_run_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('provider_http_status')->nullable();
            $t->timestampsTz();
        });
        Schema::create('price_alerts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('flight_search_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('flight_itinerary_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignUuid('observation_id')->nullable()->constrained('flight_price_observations')->nullOnDelete();
            $t->string('alert_type');
            $t->string('dedupe_key')->unique();
            $t->decimal('previous_price_brl', 12, 2)->nullable();
            $t->decimal('current_price_brl', 12, 2)->nullable();
            $t->jsonb('threshold_metadata')->nullable();
            $t->string('status');
            $t->timestampsTz();
        });
        Schema::create('notification_logs', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('alert_id')->nullable()->constrained('price_alerts')->nullOnDelete();
            $t->foreignUuid('monitoring_run_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel');
            $t->string('message_kind');
            $t->string('dedupe_key')->nullable()->unique();
            $t->string('status');
            $t->timestampTz('attempted_at');
            $t->timestampTz('sent_at')->nullable();
            $t->text('error_summary')->nullable();
            $t->timestampsTz();
        });
        Schema::create('app_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->jsonb('value_json');
            $t->timestampsTz();
        });
    }

    public function down(): void
    {
        foreach (['app_settings', 'notification_logs', 'price_alerts', 'provider_api_usages', 'api_budgets'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
