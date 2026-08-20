<?php

namespace ME\ProductionTrace\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TrcDailyKpiExport implements FromArray, WithHeadings
{
    public function __construct(private readonly array $rows)
    {
    }

    public function array(): array
    {
        return array_map(fn ($row) => [
            $row['date'],
            $row['line_dept'],
            ucfirst(str_replace('_', ' ', $row['process'])),
            $row['target'],
            $row['achievement'],
            $row['achievement_pct'],
            $row['defect'],
            $row['dhu_pct'],
            $row['rework'],
            $row['reject'],
            $row['qc_status'],
            $row['remarks'],
        ], $this->rows);
    }

    public function headings(): array
    {
        return ['Date', 'Line/Dept', 'Process', 'Target (pcs)', 'Achievement (pcs)', 'Achievement %', 'Defect (pcs)', 'DHU %', 'Rework (pcs)', 'Reject (pcs)', 'QC Status', 'Remarks'];
    }
}
