<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcShipmentCarton extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_shipment_cartons';

    protected $fillable = ['shipment_id', 'carton_id'];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(TrcShipment::class, 'shipment_id');
    }

    public function carton(): BelongsTo
    {
        return $this->belongsTo(TrcCarton::class, 'carton_id');
    }
}
