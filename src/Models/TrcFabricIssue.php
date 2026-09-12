<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcFabricIssue extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_fabric_issues';

    protected $fillable = [
        'issue_no', 'plan_line_id', 'cutting_id', 'issue_date', 'issued_by', 'received_by', 'status', 'remarks', 'created_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TrcFabricIssueItem::class, 'fabric_issue_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
