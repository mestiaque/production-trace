<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcProductionPlan;

/**
 * Generates plan_no in the PP-{YY}-{seq5} format from work/prompt2.md §4.2
 * (e.g. PP-26-00014), sequence reset per calendar year, locked to avoid
 * collisions under concurrent creates.
 */
class PlanNumberService
{
    public function next(): string
    {
        return DB::transaction(function () {
            $year = now()->format('y');
            $prefix = "PP-{$year}-";

            $last = TrcProductionPlan::withTrashed()
                ->where('plan_no', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->max(DB::raw("CAST(SUBSTRING_INDEX(plan_no, '-', -1) AS UNSIGNED)"));

            $next = str_pad((string) ((int) $last + 1), 5, '0', STR_PAD_LEFT);

            return "{$prefix}{$next}";
        });
    }
}
