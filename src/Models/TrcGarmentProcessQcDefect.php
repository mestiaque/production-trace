<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcGarmentProcessQcDefect extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_garment_process_qc_defects';

    protected $fillable = ['garment_process_qc_id', 'defect_type_id', 'qty', 'remarks'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentProcessQc::class, 'garment_process_qc_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }
}
