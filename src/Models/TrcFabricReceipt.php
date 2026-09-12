<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcFabricReceipt extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_fabric_receipts';

    protected $fillable = ['receipt_no', 'challan_no', 'supplier', 'receipt_date', 'remarks', 'created_by'];

    protected $casts = [
        'receipt_date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(TrcFabricReceiptItem::class, 'fabric_receipt_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
