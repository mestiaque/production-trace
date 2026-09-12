<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcInternalFinalDefect extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_internal_final_defects';

    protected $fillable = ['internal_final_inspection_id', 'defect_type_id', 'severity', 'qty', 'remarks'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TrcInternalFinalInspection::class, 'internal_final_inspection_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }
}
