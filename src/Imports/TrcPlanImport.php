<?php

namespace ME\ProductionTrace\Imports;

use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Pull-style parser for the Production Plan import sheet — used via
 * (new TrcPlanImport())->toCollection($file), not Excel::import(), so no
 * ToModel/collection() push method is needed. WithHeadingRow normalizes
 * headers to lowercase_snake_case keys automatically.
 */
class TrcPlanImport implements WithHeadingRow
{
    use Importable;

    public function headingRow(): int
    {
        return 1;
    }
}
