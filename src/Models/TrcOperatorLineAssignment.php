<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcOperatorLineAssignment extends Model
{
    use HasAudit;
    protected $table = 'trc_operator_line_assignments';

    protected $fillable = ['operator_id', 'line_id', 'date', 'operation', 'from_time', 'to_time', 'is_auto'];

    protected $casts = [
        'date' => 'date',
        'is_auto' => 'boolean',
    ];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(TrcOperator::class, 'operator_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }
}
