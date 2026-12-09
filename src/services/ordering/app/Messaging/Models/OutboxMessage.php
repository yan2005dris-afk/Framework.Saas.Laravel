<?php

namespace App\Messaging\Models;

use Illuminate\Database\Eloquent\Model;

class OutboxMessage extends Model
{
    protected $fillable = [
        'event_id',
        'event_type',
        'aggregate_id',
        'envelope',
        'attempts',
        'available_at',
        'locked_until',
        'published_at',
        'dead_lettered_at',
        'last_error',
    ];

    protected $casts = [
        'envelope' => 'array',
        'available_at' => 'immutable_datetime',
        'locked_until' => 'immutable_datetime',
        'published_at' => 'immutable_datetime',
        'dead_lettered_at' => 'immutable_datetime',
    ];
}
