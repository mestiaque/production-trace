<?php

namespace ME\ProductionTrace\Services;

class FgDispatchDocumentNumberService
{
    public function __construct(private readonly CodeSequenceService $sequences)
    {
    }

    public function nextReceiptNo(): string
    {
        $year = now()->format('y');

        return "RCV-{$year}-" . $this->sequences->next('fg_receipt', 5, true);
    }

    public function nextShipmentNo(): string
    {
        $year = now()->format('y');

        return "SHP-{$year}-" . $this->sequences->next('shipment', 5, true);
    }
}
