<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Traits\HasAudit;

/**
 * work/prompt2.md §5.11 — append-only, no updates/deletes; corrections are
 * new reversing rows written by the caller, never edits to this model.
 */
class TrcStageScan extends Model
{
    use HasAudit;
    protected $table = 'trc_stage_scans';

    const UPDATED_AT = null;

    protected $fillable = [
        'barcode_code', 'scannable_type', 'scannable_id', 'stage', 'action',
        'line_id', 'operator_id', 'location_id', 'plan_line_id', 'size_id',
        'qty', 'scanned_by', 'scanned_at', 'device', 'remarks',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
    ];

    public function scannable(): MorphTo
    {
        return $this->morphTo();
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(TrcOperator::class, 'operator_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function scannedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
