<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasAudit;

class TrcAqlTable extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_aql_tables';

    protected $fillable = ['lot_min', 'lot_max', 'sample_size', 'aql_level', 'accept_qty', 'reject_qty'];

    protected $casts = [
        'aql_level' => 'decimal:1',
    ];
}
