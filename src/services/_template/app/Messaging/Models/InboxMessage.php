<?php

namespace App\Messaging\Models;

use Illuminate\Database\Eloquent\Model;

class InboxMessage extends Model
{
    protected $fillable = [
        'consumer_id',
        'event_id',
        'envelope_hash',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'immutable_datetime',
    ];
}
