<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlightPriceDailySummary extends Model
{
    protected $fillable = ['flight_search_result_id', 'observed_on', 'lowest_price_brl', 'highest_price_brl', 'average_price_brl', 'observations_count'];

    protected $casts = ['observed_on' => 'date'];

    public function result()
    {
        return $this->belongsTo(FlightSearchResult::class, 'flight_search_result_id');
    }
}
