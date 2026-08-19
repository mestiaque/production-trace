<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcFabricIssue;
use ME\ProductionTrace\Models\TrcFabricRoll;

/**
 * The hard gate from work/prompt2.md §6 Module 02: a roll with
 * qc_status != pass cannot be issued, and issuing more than balance_qty is
 * rejected server-side — enforced here (service layer), not just hidden
 * from the UI's roll picker.
 */
class FabricIssueService
{
    /**
     * @param array $data ['plan_line_id', 'issue_date', 'received_by', 'remarks',
     *   'items' => [['fabric_roll_id' => int, 'issued_qty' => float], ...]]
     */
    public function issue(array $data, User $user, FabricDocumentNumberService $documentNumbers): TrcFabricIssue
    {
        return DB::transaction(function () use ($data, $user, $documentNumbers) {
            $fabricIssue = TrcFabricIssue::create([
                'issue_no' => $documentNumbers->nextIssueNo(),
                'plan_line_id' => $data['plan_line_id'],
                'issue_date' => $data['issue_date'],
                'issued_by' => $user->id,
                'received_by' => $data['received_by'] ?? null,
                'status' => 'issued',
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach ($data['items'] as $item) {
                $roll = TrcFabricRoll::whereKey($item['fabric_roll_id'])->lockForUpdate()->firstOrFail();
                $issuedQty = (float) $item['issued_qty'];

                if ($roll->qc_status !== 'pass') {
                    throw new \RuntimeException("Roll {$roll->roll_no} ({$roll->code}) cannot be issued — QC status is \"{$roll->qc_status}\", not passed.");
                }

                if ($issuedQty > (float) $roll->balance_qty) {
                    throw new \RuntimeException("Roll {$roll->roll_no}: issued qty ({$issuedQty}) exceeds available balance ({$roll->balance_qty}).");
                }

                $fabricIssue->items()->create([
                    'fabric_roll_id' => $roll->id,
                    'issued_qty' => $issuedQty,
                ]);

                $newBalance = (float) $roll->balance_qty - $issuedQty;
                $roll->update([
                    'balance_qty' => $newBalance,
                    'status' => $newBalance <= 0 ? 'issued' : 'in_store',
                ]);
            }

            return $fabricIssue;
        });
    }
}
