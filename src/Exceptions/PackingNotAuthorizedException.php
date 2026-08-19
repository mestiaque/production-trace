<?php

namespace ME\ProductionTrace\Exceptions;

/**
 * Thrown by BuyerApprovalGateService::assertPackable() — work/prompt2.md
 * §5.9's hard gate: "PackingService must throw if released_qty for the
 * plan line is 0 or if packed_qty + new_qty > released_qty."
 */
class PackingNotAuthorizedException extends \RuntimeException
{
}
