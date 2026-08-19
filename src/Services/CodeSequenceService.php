<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcCodeSequence;

/**
 * The single locked number generator every document-numbering scheme in
 * this package draws from (plan_no now, FR-/CUT-/BDL-/CTN- in later
 * phases) — work/prompt2.md §4.2 explicitly calls for one dedicated
 * `code_sequences` table locked via lockForUpdate(), never max(id)+1.
 */
class CodeSequenceService
{
    /**
     * @param string $key Logical sequence name, e.g. 'production_plan', 'cutting'.
     * @param int $pad Zero-pad width of the returned number.
     * @param bool $yearScoped When true, the sequence resets every calendar year.
     * @return string The zero-padded number only — caller prepends its own prefix/year.
     */
    public function next(string $key, int $pad = 5, bool $yearScoped = true): string
    {
        // Empty string (not null) as the "no year" sentinel — a nullable
        // unique column lets MySQL insert unlimited duplicate NULL rows,
        // which would silently break the race-safety this table exists for.
        $year = $yearScoped ? now()->format('y') : '';

        return DB::transaction(function () use ($key, $year, $pad) {
            $sequence = TrcCodeSequence::where('key', $key)->where('year', $year)->lockForUpdate()->first();

            if (! $sequence) {
                // firstOrCreate isn't atomic under concurrent first-ever-use,
                // so re-select-and-lock immediately after creating.
                TrcCodeSequence::firstOrCreate(['key' => $key, 'year' => $year], ['last_no' => 0]);
                $sequence = TrcCodeSequence::where('key', $key)->where('year', $year)->lockForUpdate()->first();
            }

            $sequence->increment('last_no');

            return str_pad((string) $sequence->last_no, $pad, '0', STR_PAD_LEFT);
        });
    }
}
