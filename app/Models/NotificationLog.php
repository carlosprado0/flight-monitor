<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = ['attempted_at' => 'datetime', 'sent_at' => 'datetime', 'next_retry_at' => 'datetime'];

    public function alert()
    {
        return $this->belongsTo(PriceAlert::class, 'alert_id');
    }

    public function run()
    {
        return $this->belongsTo(MonitoringRun::class, 'monitoring_run_id');
    }
}
