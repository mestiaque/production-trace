<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcReplacementCutting extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_replacement_cuttings';

    protected $fillable = [
        'ref_no', 'bundle_id', 'requested_qty', 'cut_qty', 'received_qty', 'status',
        'requested_by', 'cut_by', 'requested_at', 'closed_at', 'remarks', 'created_by',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(TrcBundle::class, 'bundle_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function cutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cut_by');
    }
}
