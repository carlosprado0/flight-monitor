<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PriceAlert extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = ['threshold_metadata' => 'array'];

    public function observation()
    {
        return $this->belongsTo(FlightPriceObservation::class, 'observation_id');
    }
}
