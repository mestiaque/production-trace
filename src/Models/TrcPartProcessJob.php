<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcPartProcessJob extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_part_process_jobs';

    protected $fillable = [
        'job_no', 'process_type', 'vendor_id', 'is_inhouse', 'plan_line_id',
        'issue_date', 'expected_return_date', 'receive_date', 'status', 'remarks', 'created_by',
    ];

    protected $casts = [
        'is_inhouse' => 'boolean',
        'issue_date' => 'date',
        'expected_return_date' => 'date',
        'receive_date' => 'date',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(TrcVendor::class, 'vendor_id');
    }

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TrcPartProcessJobItem::class, 'job_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isReconciled(): bool
    {
        return $this->items->every(fn (TrcPartProcessJobItem $item) => $item->receive_qty + $item->loss_qty + $item->reject_qty >= $item->issue_qty
        );
    }
}
