<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasAudit;

class TrcPartProcessJobItem extends Model
{
    use HasAudit;
    protected $table = 'trc_part_process_job_items';

    protected $fillable = ['job_id', 'bundle_id', 'issue_qty', 'receive_qty', 'loss_qty', 'reject_qty', 'status'];

    public function job(): BelongsTo
    {
        return $this->belongsTo(TrcPartProcessJob::class, 'job_id');
    }

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(TrcBundle::class, 'bundle_id');
    }

    public function qcInspections(): HasMany
    {
        return $this->hasMany(TrcPartProcessQc::class, 'job_item_id');
    }

    public function receivedBalance(): int
    {
        return $this->issue_qty - $this->receive_qty - $this->loss_qty - $this->reject_qty;
    }

    public function qcBalance(): int
    {
        return $this->receive_qty - $this->qcInspections()->sum('inspected_qty');
    }
}
