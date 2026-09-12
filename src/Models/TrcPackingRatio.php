<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcPackingRatio extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_packing_ratios';

    protected $fillable = ['packing_list_id', 'size_id', 'color_id', 'ratio_qty'];

    public function packingList(): BelongsTo
    {
        return $this->belongsTo(TrcPackingList::class, 'packing_list_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Size::class, 'size_id');
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Color::class, 'color_id');
    }
}
