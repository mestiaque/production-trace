<?php

namespace ME\ProductionTrace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAudit;

class TrcPlanLine extends Model
{
    use HasAudit;
    use SoftDeletes;

    protected $table = 'trc_plan_lines';

    protected $fillable = [
        'plan_style_id', 'sl_no', 'po_number', 'merch_order_id', 'color_id', 'fabric_id', 'fabric_code',
        'sample_rcv_status', 'trim_card_rcv_status', 'total_order_qty', 'shipped_qty',
        'sample_send_date', 'pp_meeting_date', 'plan_cut_date', 'plan_cut_close_date',
        'sewing_start_date', 'sewing_close_date', 'finishing_start_date', 'finishing_close_date',
        'fri_date', 'shipment_date', 'remarks', 'status', 'closed_at', 'closed_reason',
    ];

    protected $casts = [
        'sample_send_date' => 'date', 'pp_meeting_date' => 'date', 'plan_cut_date' => 'date',
        'plan_cut_close_date' => 'date', 'sewing_start_date' => 'date', 'sewing_close_date' => 'date',
        'finishing_start_date' => 'date', 'finishing_close_date' => 'date', 'fri_date' => 'date',
        'shipment_date' => 'date', 'closed_at' => 'datetime',
    ];

    public function planStyle(): BelongsTo
    {
        return $this->belongsTo(TrcPlanStyle::class, 'plan_style_id');
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(\ME\MerchandisingTrace\Models\Color::class, 'color_id');
    }

    public function fabric(): BelongsTo
    {
        return $this->belongsTo(TrcFabric::class, 'fabric_id');
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(TrcPlanLineSize::class, 'plan_line_id');
    }

    /**
     * The date chain the sheet expects to be non-decreasing. Returns the
     * first out-of-order pair found, or null if all set dates are in order —
     * used to flag (not block) a row per work/prompt2.md §6 Module 01.
     */
    public function dateChainViolation(): ?string
    {
        $chain = [
            'sample_send_date' => 'Sample Send', 'pp_meeting_date' => 'PP Meeting', 'plan_cut_date' => 'PCD',
            'plan_cut_close_date' => 'Plan Cut Close', 'sewing_start_date' => 'Sewing Start',
            'sewing_close_date' => 'Sewing Close', 'finishing_start_date' => 'Finishing Start',
            'finishing_close_date' => 'Finishing Close', 'fri_date' => 'FRI', 'shipment_date' => 'Shipment',
        ];

        $prevKey = null;
        $prevVal = null;
        foreach ($chain as $field => $label) {
            $val = $this->{$field};
            if ($val === null) {
                continue;
            }
            if ($prevVal !== null && $val->lt($prevVal)) {
                return "{$chain[$prevKey]} is after {$label}";
            }
            $prevKey = $field;
            $prevVal = $val;
        }

        return null;
    }
}
