<?php

namespace ME\ProductionTrace\Services;

class BuyerInspectionDocumentNumberService
{
    public function __construct(private readonly CodeSequenceService $sequences)
    {
    }

    public function nextInspectionNo(): string
    {
        $year = now()->format('y');

        return "BINS-{$year}-" . $this->sequences->next('buyer_inspection', 5, true);
    }
}
