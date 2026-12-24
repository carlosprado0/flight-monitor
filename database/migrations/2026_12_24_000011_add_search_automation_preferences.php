<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_searches', function (Blueprint $table) {
            $table->unsignedTinyInteger('priority_rank')->default(3)->after('collection_strategy');
            $table->jsonb('collection_hours')->nullable()->after('priority_rank');
            $table->timestampTz('muted_until')->nullable()->after('notification_preference');
        });
    }

    public function down(): void
    {
        Schema::table('flight_searches', function (Blueprint $table) {
            $table->dropColumn(['priority_rank', 'collection_hours', 'muted_until']);
        });
    }
};
