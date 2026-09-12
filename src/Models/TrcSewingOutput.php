<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcSewingOutput extends Model
{
    use HasAudit;
    protected $table = 'trc_sewing_outputs';

    protected $fillable = ['line_id', 'plan_line_id', 'size_id', 'operator_id', 'output_date', 'hour_slot', 'output_qty', 'entered_by'];

    protected $casts = [
        'output_date' => 'date',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Size::class, 'size_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(TrcOperator::class, 'operator_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}
