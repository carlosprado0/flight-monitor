<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FlightSearchResult extends Model
{
    use HasUuids;

    protected $fillable = ['flight_search_id', 'flight_itinerary_id', 'last_seen_at'];

    protected $casts = ['last_seen_at' => 'datetime'];

    public function itinerary()
    {
        return $this->belongsTo(FlightItinerary::class, 'flight_itinerary_id');
    }

    public function search()
    {
        return $this->belongsTo(FlightSearch::class, 'flight_search_id');
    }

    public function observations()
    {
        return $this->hasMany(FlightPriceObservation::class);
    }
}
