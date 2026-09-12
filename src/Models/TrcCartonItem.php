<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcCartonItem extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_carton_items';

    protected $fillable = ['carton_id', 'size_id', 'color_id', 'qty'];

    public function carton(): BelongsTo
    {
        return $this->belongsTo(TrcCarton::class, 'carton_id');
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
