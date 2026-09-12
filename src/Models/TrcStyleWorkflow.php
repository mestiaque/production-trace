<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcStyleWorkflow extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_style_workflows';

    protected $fillable = ['style_id', 'workflow_stage_id', 'sequence', 'is_required', 'created_by'];

    protected $casts = [
        'is_required' => 'boolean',
    ];

    public function workflowStage(): BelongsTo
    {
        return $this->belongsTo(TrcWorkflowStage::class, 'workflow_stage_id');
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Style::class, 'style_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeForStyle(Builder $query, ?int $styleId): Builder
    {
        return $query->where('style_id', $styleId);
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->whereNull('style_id');
    }
}
