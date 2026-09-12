<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcInternalFinalInspection extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_internal_final_inspections';

    protected $fillable = [
        'inspection_no', 'plan_line_id', 'inspection_date', 'offered_qty', 'aql_level', 'sample_size',
        'critical_found', 'major_found', 'minor_found', 'accept_limit', 'reject_limit',
        'result', 'released_qty', 'inspector_id', 'remarks', 'created_by',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'aql_level' => 'decimal:1',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(TrcInternalFinalDefect::class, 'internal_final_inspection_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }
}
