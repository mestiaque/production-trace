<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcSizeGroupItem extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_size_group_items';

    protected $fillable = ['size_group_id', 'size_id', 'sort_order'];

    public function sizeGroup(): BelongsTo
    {
        return $this->belongsTo(TrcSizeGroup::class, 'size_group_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Size::class, 'size_id');
    }
}
