<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcPartProcessQc extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_part_process_qc';

    protected $fillable = [
        'job_item_id', 'bundle_id', 'inspected_qty', 'pass_qty', 'reject_qty', 'rework_qty',
        'inspector_id', 'result', 'remarks', 'created_by',
    ];

    public function jobItem(): BelongsTo
    {
        return $this->belongsTo(TrcPartProcessJobItem::class, 'job_item_id');
    }

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(TrcBundle::class, 'bundle_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(TrcPartProcessQcDefect::class, 'part_process_qc_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }
}
