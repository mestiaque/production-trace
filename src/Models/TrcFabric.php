<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcFabric extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_fabrics';

    protected $fillable = [
        'fabric_code', 'description', 'composition', 'gsm', 'width', 'construction', 'uom', 'is_active', 'created_by',
    ];

    protected $casts = [
        'gsm' => 'decimal:2',
        'width' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
