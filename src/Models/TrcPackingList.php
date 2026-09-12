<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcPackingList extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_packing_lists';

    protected $fillable = [
        'pl_no', 'plan_line_id', 'buyer_id', 'pack_type', 'pack_date',
        'total_cartons', 'total_qty', 'status', 'remarks', 'created_by',
    ];

    protected $casts = [
        'pack_date' => 'date',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Buyer::class, 'buyer_id');
    }

    public function ratios(): HasMany
    {
        return $this->hasMany(TrcPackingRatio::class, 'packing_list_id');
    }

    public function cartons(): HasMany
    {
        return $this->hasMany(TrcCarton::class, 'packing_list_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
