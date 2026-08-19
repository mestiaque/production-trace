<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrcPartProcessQcDefect extends Model
{
    public $timestamps = true;

    protected $table = 'trc_part_process_qc_defects';

    protected $fillable = ['part_process_qc_id', 'defect_type_id', 'qty', 'remarks'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TrcPartProcessQc::class, 'part_process_qc_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }
}
