<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasAudit;

class TrcPlanLineSize extends Model
{
    use HasAudit;
    protected $table = 'trc_plan_line_sizes';

    protected $fillable = [
        'plan_line_id', 'size_id', 'order_qty', 'cut_qty', 'sewn_qty', 'finished_qty',
        'passed_qty', 'approved_qty', 'packed_qty', 'shipped_qty', 'reject_qty',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Size::class, 'size_id');
    }

    public function garmentUnits(): HasMany
    {
        return $this->hasMany(TrcGarmentUnit::class, 'plan_line_size_id');
    }
}
