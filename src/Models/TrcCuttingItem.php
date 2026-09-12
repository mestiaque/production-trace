<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasAudit;

class TrcCuttingItem extends Model
{
    use HasAudit;
    protected $table = 'trc_cutting_items';

    protected $fillable = ['cutting_id', 'part_id', 'size_id', 'required_qty', 'cut_qty', 'extra_qty', 'rejected_qty', 'replaced_qty'];

    public function cutting(): BelongsTo
    {
        return $this->belongsTo(TrcCutting::class, 'cutting_id');
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(TrcPart::class, 'part_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Size::class, 'size_id');
    }

    public function bundles(): HasMany
    {
        return $this->hasMany(TrcBundle::class, 'cutting_item_id');
    }

    public function getOverToleranceAttribute(): bool
    {
        return $this->required_qty > 0 && $this->cut_qty > $this->required_qty;
    }
}
