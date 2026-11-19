<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = ['attempted_at' => 'datetime', 'sent_at' => 'datetime'];
}
