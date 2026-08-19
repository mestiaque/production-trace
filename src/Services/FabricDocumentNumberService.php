<?php

namespace ME\ProductionTrace\Services;

/**
 * Document/code number formats for the Fabric module (work/prompt2.md §4.2),
 * all delegating to the shared locked CodeSequenceService.
 */
class FabricDocumentNumberService
{
    public function __construct(private readonly CodeSequenceService $sequences)
    {
    }

    public function nextReceiptNo(): string
    {
        return 'FRC-' . $this->sequences->next('fabric_receipt', 5, true);
    }

    public function nextIssueNo(): string
    {
        return 'FIS-' . $this->sequences->next('fabric_issue', 5, true);
    }

    /**
     * Roll barcode: FR-{planNo}-{roll4}, e.g. FR2600014-0007 — planNo is the
     * plan's own numeric sequence (year+seq combined, digits only), roll
     * number is sequential within the fabric receipt item it belongs to.
     */
    public function nextRollCode(string $planNo): string
    {
        $planDigits = preg_replace('/\D/', '', $planNo);
        $rollSeq = $this->sequences->next('fabric_roll_' . $planDigits, 4, false);

        return "FR{$planDigits}-{$rollSeq}";
    }
}
