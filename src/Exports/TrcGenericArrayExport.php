<?php

namespace ME\ProductionTrace\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * One reusable Excel export for every TrcExtendedReportService report —
 * mirrors ME\MerchandisingTrace\Exports\GenericArrayExport (same headers/
 * rows shape, so one exporter covers all six).
 */
class TrcGenericArrayExport implements FromArray, WithHeadings
{
    public function __construct(
        private readonly array $headers,
        private readonly array $rows,
    ) {}

    public function array(): array
    {
        return array_map(fn ($row) => array_values($row), $this->rows);
    }

    public function headings(): array
    {
        return $this->headers;
    }
}
