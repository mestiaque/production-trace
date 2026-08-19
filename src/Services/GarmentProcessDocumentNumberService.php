<?php

namespace ME\ProductionTrace\Services;

/**
 * Document number format for Module 08 jobs: WSH-{YY}-{seq5} for wash,
 * PRN-{YY}-{seq5} for garment print — each process type gets its own
 * sequence, mirroring PartProcessDocumentNumberService from P7.
 */
class GarmentProcessDocumentNumberService
{
    public function __construct(private readonly CodeSequenceService $sequences)
    {
    }

    public function nextJobNo(string $processType): string
    {
        $prefix = $processType === 'print' ? 'PRN' : 'WSH';
        $year = now()->format('y');

        return "{$prefix}-{$year}-" . $this->sequences->next('garment_process_' . $processType, 5, true);
    }
}
