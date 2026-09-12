<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcSewingQcDefect extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_sewing_qc_defects';

    protected $fillable = ['sewing_qc_inspection_id', 'defect_type_id', 'garment_unit_id', 'operator_id', 'qty', 'action'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TrcSewingQcInspection::class, 'sewing_qc_inspection_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }

    public function garmentUnit(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentUnit::class, 'garment_unit_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(TrcOperator::class, 'operator_id');
    }
}
