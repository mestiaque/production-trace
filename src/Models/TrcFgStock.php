<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcFgStock extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_fg_stock';

    protected $fillable = ['plan_line_id', 'size_id', 'color_id', 'location_id', 'carton_qty', 'piece_qty'];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Size::class, 'size_id');
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Color::class, 'color_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(TrcLocation::class, 'location_id');
    }
}
