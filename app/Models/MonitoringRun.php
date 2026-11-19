<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MonitoringRun extends Model
{
    use HasUuids;

    protected $fillable = ['origin', 'slot', 'started_at', 'completed_at', 'status', 'provider', 'request_count', 'error_code', 'error_summary', 'metrics'];

    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime', 'metrics' => 'array'];
}
