<?php

namespace ME\ProductionTrace\Exceptions;

/**
 * Thrown by BundleStageGateService::assertIssuable() — work/prompt2.md §6
 * Module 04: "Any attempt to issue an incomplete bundle to embroidery /
 * print / sewing throws BundleIncompleteException and is logged."
 */
class BundleIncompleteException extends \RuntimeException
{
}
