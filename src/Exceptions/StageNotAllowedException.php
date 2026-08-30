<?php

namespace ME\ProductionTrace\Exceptions;

/**
 * Thrown by StageGateService::assertCanMove() — work/prompt.md §8 WORKFLOW
 * ENGINE: "No stage transition may bypass it." Raised when the requested
 * target stage isn't the next stage in the entity's resolved route
 * (style_workflows override, or the default route from trc_workflow_stages
 * when the style has no override).
 */
class StageNotAllowedException extends \RuntimeException
{
}
