<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcBundleQcDefect extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_bundle_qc_defects';

    protected $fillable = ['bundle_qc_inspection_id', 'defect_type_id', 'qty', 'remarks'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TrcBundleQcInspection::class, 'bundle_qc_inspection_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }
}
