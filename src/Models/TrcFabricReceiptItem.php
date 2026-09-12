<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasAudit;

class TrcFabricReceiptItem extends Model
{
    use HasAudit;
    protected $table = 'trc_fabric_receipt_items';

    protected $fillable = ['fabric_receipt_id', 'plan_line_id', 'fabric_id', 'lot', 'received_qty', 'uom', 'remarks'];

    protected $casts = [
        'received_qty' => 'decimal:4',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(TrcFabricReceipt::class, 'fabric_receipt_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function fabric(): BelongsTo
    {
        return $this->belongsTo(TrcFabric::class, 'fabric_id');
    }

    public function rolls(): HasMany
    {
        return $this->hasMany(TrcFabricRoll::class, 'fabric_receipt_item_id');
    }
}
