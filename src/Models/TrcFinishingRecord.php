<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcFinishingRecord extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_finishing_records';

    protected $fillable = [
        'garment_unit_id', 'plan_line_id', 'size_id', 'input_at',
        'thread_trimmed', 'measured', 'pressed', 'metal_detection_done', 'metal_detect_result',
        'is_metal_blocked', 'metal_cleared_by', 'metal_cleared_at', 'poly_ready',
        'output_at', 'result', 'remarks', 'entered_by', 'created_by',
    ];

    protected $casts = [
        'input_at' => 'datetime',
        'output_at' => 'datetime',
        'metal_cleared_at' => 'datetime',
        'thread_trimmed' => 'boolean',
        'measured' => 'boolean',
        'pressed' => 'boolean',
        'metal_detection_done' => 'boolean',
        'is_metal_blocked' => 'boolean',
        'poly_ready' => 'boolean',
    ];

    public function garmentUnit(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentUnit::class, 'garment_unit_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Size::class, 'size_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function metalClearedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'metal_cleared_by');
    }

    public function isChecklistComplete(): bool
    {
        return $this->thread_trimmed && $this->measured && $this->pressed && $this->metal_detection_done && $this->poly_ready;
    }
}
