<?php

namespace ME\ProductionTrace\Services;

/**
 * work/prompt2.md §4.2-style document numbers for Module 13: PL-{YY}-{seq5}
 * for packing lists, CTN{plDigits}-{seq3} for cartons (sequential within
 * one packing list) — mirrors CuttingDocumentNumberService's bundle-code
 * shape from P5.
 */
class PackingDocumentNumberService
{
    public function __construct(private readonly CodeSequenceService $sequences)
    {
    }

    public function nextPlNo(): string
    {
        $year = now()->format('y');

        return "PL-{$year}-" . $this->sequences->next('packing_list', 5, true);
    }

    public function nextCartonCode(string $plNo, int $packingListId): string
    {
        $plDigits = preg_replace('/\D/', '', $plNo);
        $seq = $this->sequences->next('carton_' . $packingListId, 3, false);

        return "CTN{$plDigits}-{$seq}";
    }
}
