<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcSewingInput extends Model
{
    use HasAudit;
    protected $table = 'trc_sewing_inputs';

    protected $fillable = ['bundle_id', 'line_id', 'plan_line_id', 'input_date', 'input_qty', 'scanned_by', 'scanned_at'];

    protected $casts = [
        'input_date' => 'date',
        'scanned_at' => 'datetime',
    ];

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(TrcBundle::class, 'bundle_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(TrcLine::class, 'line_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function scannedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
