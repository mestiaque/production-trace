<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcReplacementCutting;

/**
 * work/prompt2.md §6 Module 04: auto-raised by BundleQcService whenever a
 * bundle comes up short, and closed by the cutting department entering the
 * shortage cut_qty — the pieces produced are then re-inspected through the
 * normal BundleQcService::inspect() flow, which increments the bundle's
 * replaced_qty (see that service for how a pass_qty is routed depending on
 * whether an open replacement request exists).
 */
class ReplacementCuttingService
{
    public function __construct(private readonly CuttingDocumentNumberService $documentNumbers)
    {
    }

    /**
     * Raises a new request, or bumps the requested_qty of an already-open
     * one for the same bundle rather than creating duplicates.
     */
    public function raiseOrUpdate(TrcBundle $bundle, int $shortageQty, User $user): TrcReplacementCutting
    {
        $existing = TrcReplacementCutting::where('bundle_id', $bundle->id)
            ->whereIn('status', ['requested', 'cut'])
            ->first();

        if ($existing) {
            $existing->update(['requested_qty' => $shortageQty]);

            return $existing;
        }

        return TrcReplacementCutting::create([
            'ref_no' => $this->documentNumbers->nextReplacementRefNo(),
            'bundle_id' => $bundle->id,
            'requested_qty' => $shortageQty,
            'status' => 'requested',
            'requested_by' => $user->id,
            'requested_at' => now(),
            'created_by' => $user->id,
        ]);
    }

    /**
     * Cutting department records how much was actually cut to cover a
     * request — flips it to "cut" so it shows up as ready for the bundle
     * QC re-scan.
     */
    public function recordCut(TrcReplacementCutting $request, int $cutQty, User $user): TrcReplacementCutting
    {
        return DB::transaction(function () use ($request, $cutQty, $user) {
            $request = TrcReplacementCutting::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($request->status === 'closed') {
                throw new \RuntimeException("Replacement request {$request->ref_no} is already closed.");
            }

            $request->update([
                'cut_qty' => $request->cut_qty + $cutQty,
                'cut_by' => $user->id,
                'status' => 'cut',
            ]);

            return $request;
        });
    }
}
