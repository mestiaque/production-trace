<?php

namespace ME\ProductionTrace\Services;

/**
 * Document/code number formats for the Cutting module (work/prompt2.md
 * §4.2), delegating to the shared locked CodeSequenceService.
 */
class CuttingDocumentNumberService
{
    public function __construct(private readonly CodeSequenceService $sequences)
    {
    }

    public function nextCutNo(): string
    {
        $year = now()->format('y');

        return "CUT-{$year}-" . $this->sequences->next('cutting', 5, true);
    }

    /**
     * Bundle: BDL-{cutSeq}-{partCode}-{sizeCode}-{seq3}, e.g. BDL00231-FRT-S-001
     * — seq3 is sequential within that one cutting_item (part x size).
     */
    public function nextBundleCode(string $cutNo, string $partCode, string $sizeCode, int $cuttingItemId): string
    {
        $cutDigits = preg_replace('/\D/', '', $cutNo);
        $seq = $this->sequences->next('bundle_' . $cuttingItemId, 3, false);

        return "BDL{$cutDigits}-{$partCode}-{$sizeCode}-{$seq}";
    }

    public function nextReplacementRefNo(): string
    {
        $year = now()->format('y');

        return "RPC-{$year}-" . $this->sequences->next('replacement_cutting', 5, true);
    }
}
