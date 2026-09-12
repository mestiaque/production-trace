<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcCartonGarmentUnit extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_carton_garment_units';

    protected $fillable = ['carton_id', 'garment_unit_id'];

    public function carton(): BelongsTo
    {
        return $this->belongsTo(TrcCarton::class, 'carton_id');
    }

    public function garmentUnit(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentUnit::class, 'garment_unit_id');
    }
}
