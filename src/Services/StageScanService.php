<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Database\Eloquent\Model;
use ME\ProductionTrace\Models\TrcStageScan;

/**
 * work/prompt2.md §5.11 — a thin, append-only write helper for the
 * universal scan log. No update/delete methods exist on purpose.
 */
class StageScanService
{
    /**
     * @param array $data ['barcode_code','stage','action','line_id','operator_id',
     *   'location_id','plan_line_id','size_id','qty','scanned_by','device','remarks']
     */
    public function log(Model $scannable, array $data): TrcStageScan
    {
        return TrcStageScan::create(array_merge($data, [
            'scannable_type' => $scannable->getMorphClass(),
            'scannable_id' => $scannable->getKey(),
            'scanned_at' => now(),
        ]));
    }
}
