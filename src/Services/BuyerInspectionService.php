<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ME\ProductionTrace\Models\TrcBuyerInspection;

/**
 * work/prompt2.md §6 Module 11 — Buyer Final QC / Inspection. A rejected
 * or hold result is expected to lead to a re-inspection later, captured
 * as a child row (parent_inspection_id) once the corrective work is done
 * — createReInspection() below, not a status flip on the same row, so
 * the full inspection history stays intact.
 */
class BuyerInspectionService
{
    public function __construct(private readonly BuyerInspectionDocumentNumberService $documentNumbers)
    {
    }

    /**
     * @param array $data ['plan_line_id','buyer_id','inspector_name','inspection_type','inspection_date',
     *   'offered_qty','inspected_qty','aql_level','sample_size','critical_found','major_found','minor_found',
     *   'result','report_ref','remarks','defects' => [['defect_type_id','severity','qty','remarks']]]
     */
    public function create(array $data, ?UploadedFile $reportFile, User $user): TrcBuyerInspection
    {
        $inspection = TrcBuyerInspection::create([
            'inspection_no' => $this->documentNumbers->nextInspectionNo(),
            'plan_line_id' => $data['plan_line_id'],
            'buyer_id' => $data['buyer_id'] ?? null,
            'inspector_name' => $data['inspector_name'] ?? null,
            'inspection_type' => $data['inspection_type'],
            'inspection_date' => $data['inspection_date'],
            'offered_qty' => $data['offered_qty'],
            'inspected_qty' => $data['inspected_qty'],
            'aql_level' => $data['aql_level'] ?? null,
            'sample_size' => $data['sample_size'] ?? null,
            'critical_found' => $data['critical_found'] ?? 0,
            'major_found' => $data['major_found'] ?? 0,
            'minor_found' => $data['minor_found'] ?? 0,
            'result' => $data['result'],
            'report_ref' => $data['report_ref'] ?? null,
            'report_file' => $reportFile ? $reportFile->store('buyer-inspection-reports', 'local') : null,
            'parent_inspection_id' => $data['parent_inspection_id'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $user->id,
        ]);

        foreach ($data['defects'] ?? [] as $defect) {
            $inspection->defects()->create($defect);
        }

        return $inspection;
    }

    public function createReInspection(TrcBuyerInspection $parent, array $data, ?UploadedFile $reportFile, User $user): TrcBuyerInspection
    {
        $data['plan_line_id'] = $parent->plan_line_id;
        $data['buyer_id'] = $data['buyer_id'] ?? $parent->buyer_id;
        $data['parent_inspection_id'] = $parent->id;

        return $this->create($data, $reportFile, $user);
    }
}
