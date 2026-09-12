<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcShipment extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_shipments';

    protected $fillable = [
        'shipment_no', 'plan_line_id', 'buyer_id', 'invoice_no', 'lc_no', 'bl_no',
        'ex_factory_date', 'shipment_date', 'destination', 'total_cartons', 'total_qty',
        'status', 'remarks', 'created_by',
    ];

    protected $casts = [
        'ex_factory_date' => 'date',
        'shipment_date' => 'date',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Buyer::class, 'buyer_id');
    }

    public function cartons(): HasMany
    {
        return $this->hasMany(TrcShipmentCarton::class, 'shipment_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
