<?php

namespace ME\ProductionTrace\Services;

/**
 * Document number format for Part-Level Process jobs (work/prompt2.md §6
 * Module 05): EMB-{YY}-{seq5} for embroidery, PRT-{YY}-{seq5} for print —
 * each process type gets its own sequence so the two never collide or
 * interleave.
 */
class PartProcessDocumentNumberService
{
    public function __construct(private readonly CodeSequenceService $sequences)
    {
    }

    public function nextJobNo(string $processType): string
    {
        $prefix = $processType === 'print' ? 'PRT' : 'EMB';
        $year = now()->format('y');

        return "{$prefix}-{$year}-" . $this->sequences->next('part_process_' . $processType, 5, true);
    }
}
