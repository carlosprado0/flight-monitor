<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FlightItinerary extends Model
{
    use HasUuids;

    protected $fillable = ['provider', 'provider_itinerary_id', 'fingerprint', 'trip_type', 'origin_iata', 'destination_iata', 'departure_at', 'arrival_at', 'return_departure_at', 'airline_codes', 'segments', 'baggage', 'booking_url', 'booking_options', 'stops', 'duration_minutes', 'last_seen_at'];

    protected $casts = ['departure_at' => 'datetime', 'arrival_at' => 'datetime', 'return_departure_at' => 'datetime', 'last_seen_at' => 'datetime', 'airline_codes' => 'array', 'segments' => 'array', 'baggage' => 'array', 'booking_options' => 'array'];
}
