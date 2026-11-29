<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecommendationOutbox extends Model
{
    protected $table = 'recommendation_outbox';

    protected $fillable = [
        'event_id',
        'type',
        'version',
        'user_id',
        'session_id',
        'anonymous_id',
        'payload',
        'occurred_at',
        'queued_at',
        'published_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'immutable_datetime',
        'queued_at' => 'immutable_datetime',
        'published_at' => 'immutable_datetime',
    ];
}
