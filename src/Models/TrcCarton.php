<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcCarton extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_cartons';

    protected $fillable = [
        'packing_list_id', 'carton_no', 'code', 'color_id', 'locked_size_id', 'locked_color_id',
        'total_qty', 'gross_weight', 'net_weight', 'length', 'width', 'height', 'cbm', 'status',
        'reopened_by', 'reopened_at', 'reopen_count', 'created_by',
    ];

    protected $casts = [
        'reopened_at' => 'datetime',
    ];

    public function packingList(): BelongsTo
    {
        return $this->belongsTo(TrcPackingList::class, 'packing_list_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TrcCartonItem::class, 'carton_id');
    }

    public function garmentUnits(): HasMany
    {
        return $this->hasMany(TrcCartonGarmentUnit::class, 'carton_id');
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Color::class, 'color_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }
}
