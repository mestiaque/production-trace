<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use ME\ProductionTrace\Models\TrcInternalFinalInspection;

/**
 * work/prompt2.md §6 Module 10 — offered qty + AQL level → sample size and
 * accept/reject limits looked up from the seeded ANSI/ASQ Z1.4 table →
 * defect entry by severity → result. Business rule (documented, not
 * explicit in the spec's terse schema line): any critical defect fails
 * the lot outright regardless of the Ac/Re numbers — the common
 * zero-tolerance-for-critical convention in garment QC; majors are
 * compared against the looked-up accept/reject limits; minors are
 * recorded but don't gate the result on their own. "Only the
 * released_qty from a passed inspection can be offered to the buyer" is
 * captured by released_qty = offered_qty on pass, 0 on fail — an
 * all-or-nothing release, since the schema has one result per lot, not a
 * partial-release breakdown.
 */
class InternalFinalQcService
{
    public function __construct(
        private readonly AqlLookupService $aql,
        private readonly CodeSequenceService $sequences,
    ) {
    }

    /**
     * @param array $data ['plan_line_id','inspection_date','offered_qty','aql_level',
     *   'critical_found','major_found','minor_found','remarks',
     *   'defects' => [['defect_type_id','severity','qty','remarks']]]
     */
    public function inspect(array $data, User $inspector): TrcInternalFinalInspection
    {
        $offeredQty = (int) $data['offered_qty'];
        $aqlLevel = (float) $data['aql_level'];
        $table = $this->aql->lookup($offeredQty, $aqlLevel);

        $criticalFound = (int) ($data['critical_found'] ?? 0);
        $majorFound = (int) ($data['major_found'] ?? 0);
        $minorFound = (int) ($data['minor_found'] ?? 0);

        $result = $criticalFound > 0 || $majorFound >= $table->reject_qty ? 'fail' : 'pass';
        $releasedQty = $result === 'pass' ? $offeredQty : 0;

        $inspection = TrcInternalFinalInspection::create([
            'inspection_no' => $this->nextInspectionNo(),
            'plan_line_id' => $data['plan_line_id'],
            'inspection_date' => $data['inspection_date'],
            'offered_qty' => $offeredQty,
            'aql_level' => $aqlLevel,
            'sample_size' => $table->sample_size,
            'critical_found' => $criticalFound,
            'major_found' => $majorFound,
            'minor_found' => $minorFound,
            'accept_limit' => $table->accept_qty,
            'reject_limit' => $table->reject_qty,
            'result' => $result,
            'released_qty' => $releasedQty,
            'inspector_id' => $inspector->id,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $inspector->id,
        ]);

        foreach ($data['defects'] ?? [] as $defect) {
            $inspection->defects()->create($defect);
        }

        return $inspection;
    }

    private function nextInspectionNo(): string
    {
        $year = now()->format('y');

        return "IFQ-{$year}-" . $this->sequences->next('internal_final_qc', 5, true);
    }
}
