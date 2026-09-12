<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcBundleQcInspection extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_bundle_qc_inspections';

    protected $fillable = [
        'bundle_id', 'inspection_date', 'inspected_qty', 'pass_qty', 'reject_qty', 'rework_qty',
        'inspector_id', 'result', 'is_replacement_pass', 'remarks', 'created_by',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'is_replacement_pass' => 'boolean',
    ];

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(TrcBundle::class, 'bundle_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(TrcBundleQcDefect::class, 'bundle_qc_inspection_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }
}
