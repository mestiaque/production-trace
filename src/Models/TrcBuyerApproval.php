<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcBuyerApproval extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_buyer_approvals';

    protected $fillable = [
        'buyer_inspection_id', 'approved_qty', 'hold_qty', 'rejected_qty', 'released_qty',
        'released_by', 'released_at', 'corrective_action', 're_inspection_required', 'status', 'created_by',
    ];

    protected $casts = [
        'released_at' => 'datetime',
        're_inspection_required' => 'boolean',
    ];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TrcBuyerInspection::class, 'buyer_inspection_id');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
