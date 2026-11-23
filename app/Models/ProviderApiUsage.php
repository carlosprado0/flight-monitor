<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ProviderApiUsage extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = [
        'requested_at' => 'datetime',
        'success_status' => 'boolean',
        'billable_assumed' => 'boolean',
    ];

    public function search()
    {
        return $this->belongsTo(FlightSearch::class, 'flight_search_id');
    }
}
