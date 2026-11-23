<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FlightPriceObservation extends Model
{
    use HasUuids;

    protected $fillable = ['flight_search_result_id', 'monitoring_run_id', 'observed_at', 'fetched_at', 'total_price_original', 'original_currency', 'total_price_brl', 'fx_rate', 'fx_source', 'fx_observed_at', 'is_estimate', 'is_confirmed', 'raw_metadata'];

    protected $casts = ['observed_at' => 'datetime', 'fetched_at' => 'datetime', 'fx_observed_at' => 'datetime', 'is_estimate' => 'boolean', 'is_confirmed' => 'boolean', 'raw_metadata' => 'array'];

    public function result()
    {
        return $this->belongsTo(FlightSearchResult::class, 'flight_search_result_id');
    }

    public function alerts()
    {
        return $this->hasMany(PriceAlert::class, 'observation_id');
    }
}
