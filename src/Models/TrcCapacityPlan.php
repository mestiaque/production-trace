<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcCapacityPlan extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_capacity_plans';

    protected $fillable = [
        'line_id', 'plan_line_id', 'plan_date',
        'working_minutes_per_operator', 'operators_available', 'efficiency_percent', 'smv', 'target_pieces',
        'capacity_pieces', 'operators_required', 'shortage_operators',
        'remarks', 'created_by',
    ];

    protected $casts = [
        'plan_date' => 'date',
        'efficiency_percent' => 'decimal:2',
        'smv' => 'decimal:2',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasShortage(): bool
    {
        return $this->shortage_operators > 0;
    }

    /**
     * Real pieces sewn on this line on this date, from the shop-floor
     * output scans (TrcSewingOutput) — never entered on this screen.
     */
    public function actualOutputQty(): int
    {
        return (int) TrcSewingOutput::query()
            ->where('line_id', $this->line_id)
            ->whereDate('output_date', $this->plan_date)
            ->sum('output_qty');
    }

    /**
     * GARMENTS_ERP_MASTER_PROMPT.md §8: "Line efficiency = (output × SMV)
     * ÷ (operators × working minutes) × 100" — the ACTUAL efficiency this
     * line ran at, as distinct from efficiency_percent above (the planned/
     * target efficiency used to compute capacity_pieces).
     */
    public function actualEfficiencyPercent(): float
    {
        return app(\ME\ProductionTrace\Services\IECalculationService::class)->lineEfficiencyPercent(
            $this->actualOutputQty(),
            (float) $this->smv,
            $this->operators_available,
            $this->working_minutes_per_operator,
        );
    }
}
