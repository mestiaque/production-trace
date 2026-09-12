<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcFabricIssueItem extends Model
{
    use HasAudit;
    public $timestamps = true;

    protected $table = 'trc_fabric_issue_items';

    protected $fillable = ['fabric_issue_id', 'fabric_roll_id', 'issued_qty'];

    protected $casts = [
        'issued_qty' => 'decimal:4',
    ];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(TrcFabricIssue::class, 'fabric_issue_id');
    }

    public function roll(): BelongsTo
    {
        return $this->belongsTo(TrcFabricRoll::class, 'fabric_roll_id');
    }
}
