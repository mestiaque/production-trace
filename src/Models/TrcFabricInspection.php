<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcFabricInspection extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_fabric_inspections';

    protected $fillable = [
        'fabric_roll_id', 'inspection_date', 'inspected_qty', 'defect_points', 'points_per_100sqyd',
        'shade_result', 'width_result', 'gsm_result', 'shrinkage_result', 'result', 'inspector_id', 'remarks', 'created_by',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'inspected_qty' => 'decimal:4',
        'points_per_100sqyd' => 'decimal:2',
    ];

    public function roll(): BelongsTo
    {
        return $this->belongsTo(TrcFabricRoll::class, 'fabric_roll_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(TrcFabricInspectionDefect::class, 'fabric_inspection_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
