<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;

class TrcApiIdempotencyKey extends Model
{
    protected $table = 'trc_api_idempotency_keys';

    protected $fillable = ['idempotency_key', 'user_id', 'response'];

    protected $casts = [
        'response' => 'array',
    ];
}
