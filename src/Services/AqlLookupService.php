<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Models\TrcAqlTable;

/**
 * work/prompt2.md §6 Module 10: "auto sample size and accept/reject
 * limits from the ANSI/ASQ Z1.4 General Inspection Level II table" — a
 * pure lookup against the seeded trc_aql_tables reference data.
 */
class AqlLookupService
{
    public function lookup(int $lotSize, float $aqlLevel): TrcAqlTable
    {
        $row = TrcAqlTable::query()
            ->where('lot_min', '<=', $lotSize)
            ->where('aql_level', $aqlLevel)
            ->where(fn ($q) => $q->whereNull('lot_max')->orWhere('lot_max', '>=', $lotSize))
            ->first();

        if (! $row) {
            throw new \RuntimeException("No AQL {$aqlLevel} table row covers a lot size of {$lotSize}.");
        }

        return $row;
    }
}
