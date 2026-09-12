<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcBuyerInspectionDefect extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_buyer_inspection_defects';

    protected $fillable = ['buyer_inspection_id', 'defect_type_id', 'severity', 'qty', 'remarks'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TrcBuyerInspection::class, 'buyer_inspection_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }
}
