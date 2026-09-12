<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcDailyTarget extends Model
{
    use HasAudit;
    protected $table = 'trc_daily_targets';

    protected $fillable = ['date', 'plan_line_id', 'line_id', 'department_id', 'stage', 'target_qty', 'set_by'];

    protected $casts = [
        'date' => 'date',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(TrcDepartment::class, 'department_id');
    }

    public function setBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }
}
