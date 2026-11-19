<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FlightSearchOrigin extends Model
{
    use HasUuids;

    protected $fillable = ['origin_iata'];

    public function search()
    {
        return $this->belongsTo(FlightSearch::class, 'flight_search_id');
    }
}
