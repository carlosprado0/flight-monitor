<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FlightSearch extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'destination_iata', 'trip_type', 'date_mode', 'departure_date', 'departure_month', 'return_date', 'min_stay_days', 'max_stay_days', 'passengers', 'max_stops', 'target_price_brl', 'drop_threshold_pct', 'preferred_booking_provider', 'preferred_airline', 'preferred_departure_from', 'preferred_departure_to', 'preferred_fare_type', 'daily_request_limit', 'collection_strategy', 'priority_rank', 'collection_hours', 'notification_preference', 'muted_until', 'consecutive_failures', 'is_active', 'archived_at'];

    protected $casts = ['departure_date' => 'date', 'departure_month' => 'date', 'return_date' => 'date', 'preferred_departure_from' => 'datetime:H:i', 'preferred_departure_to' => 'datetime:H:i', 'collection_hours' => 'array', 'muted_until' => 'datetime', 'is_active' => 'boolean', 'archived_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function origins()
    {
        return $this->hasMany(FlightSearchOrigin::class);
    }

    public function results()
    {
        return $this->hasMany(FlightSearchResult::class);
    }
}
