<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcStylePart extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_style_parts';

    protected $fillable = [
        'style_id', 'part_id', 'qty_per_garment', 'requires_embroidery', 'requires_print', 'is_critical', 'created_by',
    ];

    protected $casts = [
        'requires_embroidery' => 'boolean',
        'requires_print' => 'boolean',
        'is_critical' => 'boolean',
    ];

    public function style(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Style::class, 'style_id');
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(TrcPart::class, 'part_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
