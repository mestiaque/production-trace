<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcSewingQcInspection extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_sewing_qc_inspections';

    protected $fillable = [
        'type', 'line_id', 'plan_line_id', 'size_id', 'inspection_date', 'hour_slot',
        'inspected_qty', 'pass_qty', 'defect_qty', 'rework_qty', 'reject_qty', 'dhu',
        'inspector_id', 'result', 'remarks', 'created_by',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'dhu' => 'decimal:2',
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

    public function defects(): HasMany
    {
        return $this->hasMany(TrcSewingQcDefect::class, 'sewing_qc_inspection_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function recomputeDhu(): void
    {
        $this->dhu = $this->inspected_qty > 0 ? round(($this->defect_qty / $this->inspected_qty) * 100, 2) : 0;
    }
}
