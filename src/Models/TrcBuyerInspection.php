<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcBuyerInspection extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_buyer_inspections';

    protected $fillable = [
        'inspection_no', 'plan_line_id', 'buyer_id', 'inspector_name', 'inspection_type', 'inspection_date',
        'offered_qty', 'inspected_qty', 'aql_level', 'sample_size', 'critical_found', 'major_found', 'minor_found',
        'result', 'report_ref', 'report_file', 'parent_inspection_id', 'remarks', 'created_by',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'aql_level' => 'decimal:1',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Buyer::class, 'buyer_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_inspection_id');
    }

    public function reInspections(): HasMany
    {
        return $this->hasMany(self::class, 'parent_inspection_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(TrcBuyerInspectionDefect::class, 'buyer_inspection_id');
    }

    public function approval(): HasOne
    {
        return $this->hasOne(TrcBuyerApproval::class, 'buyer_inspection_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
