<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcBundle extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_bundles';

    protected $fillable = [
        'bundle_no', 'code', 'cutting_id', 'cutting_item_id', 'part_id', 'size_id', 'color_id', 'plan_line_id',
        'bundle_qty', 'ok_qty', 'reject_qty', 'replaced_qty', 'requires_embroidery', 'requires_print',
        'qc_status', 'status', 'current_stage', 'created_by',
    ];

    protected $casts = [
        'requires_embroidery' => 'boolean',
        'requires_print' => 'boolean',
    ];

    public function cutting(): BelongsTo
    {
        return $this->belongsTo(TrcCutting::class, 'cutting_id');
    }

    public function cuttingItem(): BelongsTo
    {
        return $this->belongsTo(TrcCuttingItem::class, 'cutting_item_id');
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(TrcPart::class, 'part_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Size::class, 'size_id');
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Color::class, 'color_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function qcInspections(): HasMany
    {
        return $this->hasMany(TrcBundleQcInspection::class, 'bundle_id');
    }

    public function replacementCuttings(): HasMany
    {
        return $this->hasMany(TrcReplacementCutting::class, 'bundle_id');
    }

    public function processJobItems(): HasMany
    {
        return $this->hasMany(TrcPartProcessJobItem::class, 'bundle_id');
    }

    public function requiresProcess(string $processType): bool
    {
        return match ($processType) {
            'embroidery' => (bool) $this->requires_embroidery,
            'print' => (bool) $this->requires_print,
            default => false,
        };
    }

    public function scopeOfStage(Builder $query, string $stage): Builder
    {
        return $query->where('current_stage', $stage);
    }

    public function shortageQty(): int
    {
        return max(0, $this->bundle_qty - $this->ok_qty - $this->replaced_qty);
    }

    public function isComplete(): bool
    {
        return $this->status === 'complete';
    }
}
