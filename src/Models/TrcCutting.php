<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcCutting extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_cuttings';

    protected $fillable = [
        'cut_no', 'plan_line_id', 'cut_date', 'table_no', 'lay_no', 'marker_length', 'layer_qty',
        'fabric_issue_id', 'cut_by', 'status', 'remarks', 'created_by',
    ];

    protected $casts = [
        'cut_date' => 'date',
        'marker_length' => 'decimal:2',
    ];

    public function planLine(): BelongsTo
    {
        return $this->belongsTo(TrcPlanLine::class, 'plan_line_id');
    }

    public function fabricIssue(): BelongsTo
    {
        return $this->belongsTo(TrcFabricIssue::class, 'fabric_issue_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TrcCuttingItem::class, 'cutting_id');
    }

    public function bundles(): HasMany
    {
        return $this->hasMany(TrcBundle::class, 'cutting_id');
    }

    public function cutter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cut_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
