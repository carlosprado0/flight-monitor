<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FlightSearch extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'destination_iata', 'trip_type', 'date_mode', 'departure_date', 'departure_month', 'return_date', 'min_stay_days', 'max_stay_days', 'passengers', 'max_stops', 'target_price_brl', 'drop_threshold_pct', 'preferred_booking_provider', 'daily_request_limit', 'consecutive_failures', 'is_active', 'archived_at'];

    protected $casts = ['departure_date' => 'date', 'departure_month' => 'date', 'return_date' => 'date', 'is_active' => 'boolean', 'archived_at' => 'datetime'];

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
