<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcFgReceipt extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_fg_receipts';

    protected $fillable = ['receipt_no', 'receive_date', 'received_by', 'created_by'];

    protected $casts = [
        'receive_date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(TrcFgReceiptItem::class, 'fg_receipt_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
