<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcGarmentUnit extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_garment_units';

    protected $fillable = [
        'plan_line_size_id', 'code', 'serial', 'current_stage', 'status',
        'line_id', 'operator_id', 'bundle_id', 'carton_id',
        'sewn_at', 'qc_at', 'finished_at', 'approved_at', 'packed_at', 'shipped_at',
    ];

    protected $casts = [
        'sewn_at' => 'datetime', 'qc_at' => 'datetime', 'finished_at' => 'datetime',
        'approved_at' => 'datetime', 'packed_at' => 'datetime', 'shipped_at' => 'datetime',
    ];

    public function planLineSize(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLineSize::class, 'plan_line_size_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(TrcOperator::class, 'operator_id');
    }

    public function processJobItems(): HasMany
    {
        return $this->hasMany(TrcGarmentProcessJobItem::class, 'garment_unit_id');
    }

    public function finishingRecords(): HasMany
    {
        return $this->hasMany(TrcFinishingRecord::class, 'garment_unit_id');
    }

    public function cartonUnit(): HasOne
    {
        return $this->hasOne(TrcCartonGarmentUnit::class, 'garment_unit_id');
    }

    public function carton(): BelongsTo
    {
        return $this->belongsTo(TrcCarton::class, 'carton_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeAtStage(Builder $query, string $stage): Builder
    {
        return $query->where('current_stage', $stage);
    }

    /**
     * Soft reference to mer_styles.id (Merchandising package), used by
     * StageGateService to resolve this piece's configured route. Null when
     * the plan style has no style master linked yet — StageGateService
     * falls back to the default route in that case.
     */
    public function resolveStyleId(): ?int
    {
        return $this->planLineSize?->planLine?->planStyle?->style_id;
    }
}
