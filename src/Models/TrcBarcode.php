<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasAudit;

class TrcBarcode extends Model
{
    use HasAudit;
    protected $table = 'trc_barcodes';

    protected $fillable = ['code', 'type', 'barcodeable_type', 'barcodeable_id', 'printed_count', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function barcodeable(): MorphTo
    {
        return $this->morphTo();
    }

    public function printLogs(): HasMany
    {
        return $this->hasMany(TrcBarcodePrintLog::class, 'barcode_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }
}
