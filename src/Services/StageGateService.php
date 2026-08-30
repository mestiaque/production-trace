<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Exceptions\StageNotAllowedException;
use ME\ProductionTrace\Models\TrcStyleWorkflow;
use ME\ProductionTrace\Models\TrcWorkflowStage;

/**
 * work/prompt.md §8 WORKFLOW ENGINE — the single source of truth for
 * "what stage can this style's entity move to next", replacing hard-coded
 * stage-string arrays scattered across the per-entity gate services
 * (CLAUDE.md rule #1: "Never hard-code a production sequence anywhere").
 *
 * Route resolution, in priority order:
 *   1. trc_style_workflows rows for this specific style_id (an override).
 *   2. trc_style_workflows rows with style_id = NULL (the configured
 *      system default, if an admin has set one up).
 *   3. trc_workflow_stages directly, ordered by sequence, filtered by
 *      applies_to — the zero-config fallback so every existing
 *      install keeps behaving exactly as it did before this table
 *      existed.
 *
 * A stage flagged is_optional (workflow_stages) or is_required=false
 * (a style_workflows override) may be skipped — canMove() treats every
 * stage from current+1 onward as reachable as long as it's optional,
 * stopping at (and including) the first required stage found. This is
 * what lets a style route around Washing/Print while still guaranteeing
 * Finishing is the eventual, mandatory next stop.
 */
class StageGateService
{
    /**
     * @return array<int, array{code: string, required: bool}> ordered by sequence
     */
    public function route(?int $styleId, string $appliesTo): array
    {
        $rows = $this->styleWorkflowRows($styleId);

        if ($rows->isEmpty() && $styleId !== null) {
            $rows = $this->styleWorkflowRows(null);
        }

        if ($rows->isNotEmpty()) {
            return $rows
                ->filter(fn ($row) => $row->workflowStage && $row->workflowStage->applies_to === $appliesTo)
                ->map(fn ($row) => ['code' => $row->workflowStage->code, 'required' => (bool) $row->is_required])
                ->values()
                ->all();
        }

        return TrcWorkflowStage::query()
            ->active()
            ->where('applies_to', $appliesTo)
            ->orderBy('sequence')
            ->get()
            ->map(fn ($stage) => ['code' => $stage->code, 'required' => ! $stage->is_optional])
            ->values()
            ->all();
    }

    private function styleWorkflowRows(?int $styleId)
    {
        return TrcStyleWorkflow::query()
            ->forStyle($styleId)
            ->with('workflowStage')
            ->orderBy('sequence')
            ->get();
    }

    /**
     * @return string[] stage codes reachable from $currentStageCode without
     *                   skipping past a required stage
     */
    public function allowedNextStages(?int $styleId, string $appliesTo, string $currentStageCode): array
    {
        $route = $this->route($styleId, $appliesTo);

        $currentIndex = null;
        foreach ($route as $i => $stage) {
            if ($stage['code'] === $currentStageCode) {
                $currentIndex = $i;
                break;
            }
        }

        $start = $currentIndex === null ? 0 : $currentIndex + 1;

        $allowed = [];
        for ($i = $start; $i < count($route); $i++) {
            $allowed[] = $route[$i]['code'];
            if ($route[$i]['required']) {
                break;
            }
        }

        return $allowed;
    }

    public function canMove(?int $styleId, string $appliesTo, string $currentStageCode, string $toStageCode): bool
    {
        return in_array($toStageCode, $this->allowedNextStages($styleId, $appliesTo, $currentStageCode), true);
    }

    public function assertCanMove(?int $styleId, string $appliesTo, string $currentStageCode, string $toStageCode): void
    {
        if (! $this->canMove($styleId, $appliesTo, $currentStageCode, $toStageCode)) {
            $allowed = $this->allowedNextStages($styleId, $appliesTo, $currentStageCode);
            $allowedList = $allowed === [] ? 'none — end of route' : implode(', ', $allowed);

            throw new StageNotAllowedException(
                "Cannot move from '{$currentStageCode}' to '{$toStageCode}' — this style's configured route allows only: {$allowedList}."
            );
        }
    }
}
