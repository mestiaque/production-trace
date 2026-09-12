<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcSewingHourlyTarget extends Model
{
    use HasAudit;
    protected $table = 'trc_sewing_hourly_targets';

    protected $fillable = ['line_id', 'plan_line_id', 'date', 'hour_slot', 'target_qty', 'achieved_qty', 'set_by'];

    protected $casts = [
        'date' => 'date',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function setBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }

    public function efficiencyPercent(): float
    {
        return $this->target_qty > 0 ? round(($this->achieved_qty / $this->target_qty) * 100, 1) : 0.0;
    }
}
