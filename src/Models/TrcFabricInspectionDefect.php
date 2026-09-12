<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcFabricInspectionDefect extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_fabric_inspection_defects';

    protected $fillable = ['fabric_inspection_id', 'defect_type_id', 'point_value', 'qty', 'position'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TrcFabricInspection::class, 'fabric_inspection_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }

    public function totalPoints(): int
    {
        return (int) $this->point_value * (int) $this->qty;
    }
}
