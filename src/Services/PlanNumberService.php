<?php

namespace ME\ProductionTrace\Services;

/**
 * Generates plan_no in the PP-{YY}-{seq5} format from work/prompt2.md §4.2
 * (e.g. PP-26-00014). Delegates the locked increment to CodeSequenceService
 * (P3's shared code_sequences generator) — this class just owns the prefix
 * format, matching how every other document number (FR-, CUT-, BDL-, CTN-)
 * will be composed in later phases.
 */
class PlanNumberService
{
    public function __construct(private readonly CodeSequenceService $sequences)
    {
    }

    public function next(): string
    {
        $year = now()->format('y');
        $seq = $this->sequences->next('production_plan', 5, true);

        return "PP-{$year}-{$seq}";
    }
}
