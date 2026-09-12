<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcBarcodePrintLog extends Model
{
    use HasAudit;
    protected $table = 'trc_barcode_print_logs';

    protected $fillable = ['barcode_id', 'printed_by', 'printed_at', 'copies', 'reason'];

    protected $casts = [
        'printed_at' => 'datetime',
    ];

    public function barcode(): BelongsTo
    {
        return $this->belongsTo(TrcBarcode::class, 'barcode_id');
    }

    public function printer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }
}
