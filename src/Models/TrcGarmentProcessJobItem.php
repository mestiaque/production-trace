<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasAudit;

class TrcGarmentProcessJobItem extends Model
{
    use HasAudit;
    protected $table = 'trc_garment_process_job_items';

    protected $fillable = ['job_id', 'garment_unit_id', 'status'];

    public function job(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentProcessJob::class, 'job_id');
    }

    public function garmentUnit(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentUnit::class, 'garment_unit_id');
    }

    public function qcInspections(): HasMany
    {
        return $this->hasMany(TrcGarmentProcessQc::class, 'job_item_id');
    }
}
