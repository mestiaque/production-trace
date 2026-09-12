<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcProductionPlan extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_production_plans';

    protected $fillable = [
        'plan_no', 'buyer_id', 'product_id', 'season_id', 'size_group_id', 'up_date',
        'order_ref', 'status', 'remarks', 'created_by',
    ];

    protected $casts = [
        'up_date' => 'date',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Buyer::class, 'buyer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(TrcProduct::class, 'product_id');
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(TrcSeason::class, 'season_id');
    }

    public function sizeGroup(): BelongsTo
    {
        return $this->belongsTo(TrcSizeGroup::class, 'size_group_id');
    }

    public function styles(): HasMany
    {
        return $this->hasMany(TrcPlanStyle::class, 'production_plan_id')->orderBy('sort_order');
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function totalOrderQty(): int
    {
        return (int) TrcPlanLine::query()
            ->whereIn('plan_style_id', $this->styles()->pluck('id'))
            ->sum('total_order_qty');
    }

    public function generatedGarmentUnitsCount(): int
    {
        return (int) TrcGarmentUnit::query()
            ->whereIn('plan_line_size_id', TrcPlanLineSize::query()
                ->whereIn('plan_line_id', TrcPlanLine::query()
                    ->whereIn('plan_style_id', $this->styles()->pluck('id'))
                    ->pluck('id'))
                ->pluck('id'))
            ->count();
    }
}
