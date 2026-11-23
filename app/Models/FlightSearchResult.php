<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FlightSearchResult extends Model
{
    use HasUuids;

    protected $fillable = ['flight_search_id', 'flight_itinerary_id', 'last_seen_at', 'share_token', 'share_expires_at'];

    protected $casts = ['last_seen_at' => 'datetime', 'share_expires_at' => 'datetime'];

    public function ensureShareToken(): string
    {
        if (! $this->share_token) {
            $this->forceFill(['share_token' => (string) Str::uuid()])->save();
        }

        return $this->share_token;
    }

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

    public function dailySummaries()
    {
        return $this->hasMany(FlightPriceDailySummary::class)->orderByDesc('observed_on');
    }
}
