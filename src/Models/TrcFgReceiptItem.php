<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcFgReceiptItem extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_fg_receipt_items';

    protected $fillable = ['fg_receipt_id', 'carton_id', 'location_id'];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(TrcFgReceipt::class, 'fg_receipt_id');
    }

    public function carton(): BelongsTo
    {
        return $this->belongsTo(TrcCarton::class, 'carton_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(TrcLocation::class, 'location_id');
    }
}
