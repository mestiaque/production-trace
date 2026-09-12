<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasAudit;

class TrcCodeSequence extends Model
{
    use HasAudit;
    protected $table = 'trc_code_sequences';

    protected $fillable = ['key', 'year', 'last_no'];
}
