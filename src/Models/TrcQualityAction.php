<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrcQualityAction extends Model
{
    use HasAudit;

    protected $table = 'trc_quality_actions';

    protected $fillable = [
        'date', 'plan_line_id', 'line_id', 'process', 'defect_type_id',
        'root_cause', 'corrective_action', 'owner_id', 'due_date', 'status', 'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'due_date' => 'date',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
