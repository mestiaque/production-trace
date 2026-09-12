<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcGarmentProcessQc extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_garment_process_qc';

    protected $fillable = [
        'job_item_id', 'garment_unit_id', 'result', 'shade_result', 'hand_feel_result',
        'shrinkage_result', 'measurement_result', 'inspector_id', 'remarks', 'created_by',
    ];

    public function jobItem(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentProcessJobItem::class, 'job_item_id');
    }

    public function garmentUnit(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentUnit::class, 'garment_unit_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(TrcGarmentProcessQcDefect::class, 'garment_process_qc_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }
}
