<?php

namespace ME\ProductionTrace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasAudit;

class TrcReworkLog extends Model
{
    use HasAudit;
    protected $table = 'trc_rework_logs';

    protected $fillable = ['garment_unit_id', 'stage', 'defect_type_id', 'qty', 'sent_at', 'returned_at', 'status', 'by_user'];

    protected $casts = [
        'sent_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function garmentUnit(): BelongsTo
    {
        return $this->belongsTo(TrcGarmentUnit::class, 'garment_unit_id');
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(TrcDefectType::class, 'defect_type_id');
    }

    public function byUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'by_user');
    }
}
