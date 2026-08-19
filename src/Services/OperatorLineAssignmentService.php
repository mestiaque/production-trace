<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Models\TrcOperatorLineAssignment;

/**
 * work/prompt2.md §6 Module 06: "je operator scan korbe seta tar line e
 * assign hobe" — on scan, resolve/auto-create the operator's assignment
 * for today to the line the scanning station belongs to. One row per
 * operator per day (unique(operator_id,date)); a later scan at a
 * different line on the same day just moves the assignment (last scan
 * wins), rather than blocking.
 */
class OperatorLineAssignmentService
{
    public function autoAssign(TrcOperator $operator, TrcLine $line, string $date): TrcOperatorLineAssignment
    {
        $assignment = TrcOperatorLineAssignment::where('operator_id', $operator->id)->where('date', $date)->first();

        if (! $assignment) {
            return TrcOperatorLineAssignment::create([
                'operator_id' => $operator->id,
                'line_id' => $line->id,
                'date' => $date,
                'is_auto' => true,
            ]);
        }

        if ($assignment->line_id !== $line->id) {
            $assignment->update(['line_id' => $line->id]);
        }

        return $assignment;
    }
}
