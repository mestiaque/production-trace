<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;

class TrcCodeSequence extends Model
{
    protected $table = 'trc_code_sequences';

    protected $fillable = ['key', 'year', 'last_no'];
}
