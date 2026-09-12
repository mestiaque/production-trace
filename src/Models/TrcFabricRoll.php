<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcFabricRoll extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_fabric_rolls';

    protected $fillable = [
        'fabric_receipt_item_id', 'plan_line_id', 'roll_no', 'code', 'shade', 'batch_lot', 'qty', 'uom',
        'width', 'gsm', 'location_id', 'qc_status', 'balance_qty', 'status', 'created_by',
    ];

    protected $casts = [
        'qty' => 'decimal:4',
        'balance_qty' => 'decimal:4',
        'width' => 'decimal:2',
        'gsm' => 'decimal:2',
    ];

    public function receiptItem(): BelongsTo
    {
        return $this->belongsTo(TrcFabricReceiptItem::class, 'fabric_receipt_item_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(TrcLocation::class, 'location_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(TrcFabricInspection::class, 'fabric_roll_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeIssuable(Builder $query): Builder
    {
        return $query->where('qc_status', 'pass')->where('balance_qty', '>', 0);
    }
}
