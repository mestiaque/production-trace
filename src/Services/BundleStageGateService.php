<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Support\Facades\Log;
use ME\ProductionTrace\Exceptions\BundleIncompleteException;
use ME\ProductionTrace\Models\TrcBundle;

/**
 * The single gate every future issue-to-embroidery/print/sewing action
 * (P7/P8) must call before moving a bundle forward — work/prompt2.md §6
 * Module 04 hard gate + §8's "single source of truth" principle, scoped
 * here to the one check that exists in P6 (bundle completeness). Later
 * phases extend this same gate with their own preconditions rather than
 * re-implementing the check.
 */
class BundleStageGateService
{
    public function assertIssuable(TrcBundle $bundle): void
    {
        if (! $bundle->isComplete()) {
            Log::warning('Blocked attempt to issue an incomplete bundle', [
                'bundle_id' => $bundle->id,
                'bundle_no' => $bundle->bundle_no,
                'shortage' => $bundle->shortageQty(),
            ]);

            throw new BundleIncompleteException("Bundle {$bundle->bundle_no} is INCOMPLETE — shortage of {$bundle->shortageQty()} pcs. It cannot move to the next stage until replacement cutting covers the shortage.");
        }
    }
}
