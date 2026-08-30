<?php

namespace ME\ProductionTrace\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use ME\ProductionTrace\Models\TrcApiIdempotencyKey;
use ME\ProductionTrace\Models\TrcCarton;
use ME\ProductionTrace\Models\TrcFgReceipt;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Models\TrcPartProcessJob;
use ME\ProductionTrace\Models\TrcPartProcessJobItem;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\BundleQcService;
use ME\ProductionTrace\Services\CartonService;
use ME\ProductionTrace\Services\FgReceiptService;
use ME\ProductionTrace\Services\FinishingService;
use ME\ProductionTrace\Services\PartProcessJobService;
use ME\ProductionTrace\Services\PartProcessQcService;
use ME\ProductionTrace\Services\SewingInputService;
use ME\ProductionTrace\Services\SewingOutputService;
use ME\ProductionTrace\Services\SewingQcService;

/**
 * work/prompt2.md §6 Module 15 — POST /api/production-trace/scan for
 * handheld/PWA devices. Sanctum token auth (see routes/api.php),
 * idempotency-key replay protection so a resent offline-queued scan
 * never double-counts.
 *
 * Scope trim: every module in this package has its own multi-step web
 * flow (issue → receive → QC, etc.) built across P4-P14; wiring all of
 * them into one generic API dispatcher would be a second full build.
 * This endpoint covers the highest-frequency floor actions a handheld
 * device actually performs many times a minute — bundle input to sewing
 * (P8 Screen A), sewing output scan (P8 Screen B), sewing QC (P9), and a
 * quick-decision bundle QC scan (P6, whole remaining balance passed or
 * rejected in one tap — a qty split still goes through the web form),
 * finishing input scan (P9), carton packing scan (P13), FG receipt scan
 * (P14), and embroidery/print job issue/receive/QC (P7) — as the concrete,
 * working implementation of the {code, stage, action} contract the spec
 * defines; adding another stage/action pair later is a small `match()`
 * addition here, not a new endpoint.
 */
class TrcScanApiController extends Controller
{
    public function scan(
        Request $request,
        BarcodeService $barcodes,
        SewingInputService $sewingInput,
        SewingOutputService $sewingOutput,
        SewingQcService $sewingQc,
        BundleQcService $bundleQc,
        FinishingService $finishing,
        CartonService $cartons,
        FgReceiptService $fgReceipts,
        PartProcessJobService $partProcessJobs,
        PartProcessQcService $partProcessQc,
    ): JsonResponse {
        $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'stage' => ['required', 'string'],
            'action' => ['required', 'string'],
            'line_id' => ['nullable', 'integer'],
            'operator_id' => ['nullable', 'integer'],
            'carton_id' => ['nullable', 'integer'],
            'receipt_id' => ['nullable', 'integer'],
            'location_id' => ['nullable', 'integer'],
            'job_id' => ['nullable', 'integer'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'defects' => ['nullable', 'array'],
        ]);

        $existing = TrcApiIdempotencyKey::where('idempotency_key', $request->idempotency_key)->first();
        if ($existing) {
            return response()->json($existing->response);
        }

        $user = $request->user();

        try {
            [$message, $data] = match (true) {
                $request->stage === 'sewing' && $request->action === 'in' => $this->handleSewingInput($request, $user, $barcodes, $sewingInput),
                $request->stage === 'sewing' && $request->action === 'out' => $this->handleSewingOutput($request, $user, $barcodes, $sewingOutput),
                $request->stage === 'sewing_qc' => $this->handleSewingQc($request, $user, $barcodes, $sewingQc),
                $request->stage === 'bundle_qc' => $this->handleBundleQc($request, $user, $barcodes, $bundleQc),
                $request->stage === 'finishing' && $request->action === 'in' => $this->handleFinishingIn($request, $user, $barcodes, $finishing),
                $request->stage === 'carton' && $request->action === 'pack' => $this->handleCartonPack($request, $user, $barcodes, $cartons),
                $request->stage === 'fg' && $request->action === 'receive' => $this->handleFgReceive($request, $user, $barcodes, $fgReceipts),
                $request->stage === 'part_process' && $request->action === 'issue' => $this->handlePartProcessIssue($request, $user, $barcodes, $partProcessJobs),
                $request->stage === 'part_process' && $request->action === 'receive' => $this->handlePartProcessReceive($request, $user, $barcodes, $partProcessJobs),
                $request->stage === 'part_process_qc' => $this->handlePartProcessQc($request, $user, $barcodes, $partProcessQc),
                default => throw new \RuntimeException("Unsupported stage/action combination \"{$request->stage}/{$request->action}\"."),
            };

            $response = [
                'ok' => true,
                'message' => $message,
                'data' => $data,
                'next_action' => 'scan_next_piece',
                'cue' => 'ok_beep',
            ];

            TrcApiIdempotencyKey::create([
                'idempotency_key' => $request->idempotency_key,
                'user_id' => $user?->id,
                'response' => $response,
            ]);

            return response()->json($response);
        } catch (\RuntimeException $e) {
            // Not cached — a genuine failure should be retryable once the
            // underlying condition (wrong line, piece not ready, etc.) is
            // fixed, unlike a resent success which must never re-apply.
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
                'data' => null,
                'next_action' => 'retry',
                'cue' => 'error_buzz',
            ], 422);
        }
    }

    private function handleSewingInput(Request $request, $user, BarcodeService $barcodes, SewingInputService $service): array
    {
        if (! $user?->can('trc_sewing_input.add')) {
            throw new \RuntimeException('Not authorized for sewing input scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'bundle' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered bundle code.");
        }

        $line = TrcLine::findOrFail($request->line_id);
        $operator = TrcOperator::findOrFail($request->operator_id);

        $input = $service->scanIn($barcode->barcodeable, $line, $operator, $user);

        return ["Bundle {$barcode->barcodeable->bundle_no} input to {$line->name} ({$input->input_qty} pcs).", ['bundle_no' => $barcode->barcodeable->bundle_no, 'input_qty' => $input->input_qty]];
    }

    /**
     * Quick-decision bundle QC: the whole remaining balance (bundle_qty −
     * ok_qty − reject_qty, or an open replacement's outstanding qty) is
     * scored pass or reject in one tap — a qty split still needs the web
     * form, same trim as sewing_qc's per-piece actions above.
     */
    private function handleBundleQc(Request $request, $user, BarcodeService $barcodes, BundleQcService $service): array
    {
        if (! in_array($request->action, ['pass', 'reject'], true)) {
            throw new \RuntimeException("Unsupported stage/action combination \"{$request->stage}/{$request->action}\".");
        }
        if (! $user?->can('trc_bundle_qc.add')) {
            throw new \RuntimeException('Not authorized for bundle QC scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'bundle' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered bundle code.");
        }

        $bundle = $barcode->barcodeable;
        $balance = max(0, $bundle->bundle_qty - $bundle->ok_qty - $bundle->reject_qty);

        if ($balance <= 0) {
            throw new \RuntimeException("Bundle {$bundle->bundle_no} has no remaining balance to inspect.");
        }

        $inspection = $service->inspect($bundle, [
            'inspection_date' => now()->toDateString(),
            'pass_qty' => $request->action === 'pass' ? $balance : 0,
            'reject_qty' => $request->action === 'reject' ? $balance : 0,
            'defects' => $request->input('defects', []),
        ], $user);

        $bundle->refresh();

        return ["Bundle {$bundle->bundle_no} scored {$request->action} ({$balance} pcs) — status: {$bundle->status}.", ['bundle_no' => $bundle->bundle_no, 'status' => $bundle->status, 'inspection_id' => $inspection->id]];
    }

    private function handleSewingOutput(Request $request, $user, BarcodeService $barcodes, SewingOutputService $service): array
    {
        if (! $user?->can('trc_sewing_output.add')) {
            throw new \RuntimeException('Not authorized for sewing output scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'garment' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered garment piece code.");
        }

        $line = TrcLine::findOrFail($request->line_id);
        $operator = TrcOperator::findOrFail($request->operator_id);

        $garment = $service->scanOut($barcode->barcodeable, $line, $operator, $user);

        return ["Piece {$garment->code} registered as sewn on {$line->name}.", ['code' => $garment->code, 'current_stage' => $garment->current_stage]];
    }

    private function handleSewingQc(Request $request, $user, BarcodeService $barcodes, SewingQcService $service): array
    {
        if (! in_array($request->action, ['pass', 'rework', 'reject', 'pass_after_rework'], true)) {
            throw new \RuntimeException("Unsupported stage/action combination \"{$request->stage}/{$request->action}\".");
        }
        if (! $user?->can('trc_sewing_qc.add')) {
            throw new \RuntimeException('Not authorized for sewing QC scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'garment' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered garment piece code.");
        }

        $inspection = $service->inspectPiece($barcode->barcodeable, $request->action, $request->input('defects', []), $user);

        return ["Piece recorded as \"{$request->action}\".", ['inspection_id' => $inspection->id, 'dhu' => (string) $inspection->dhu]];
    }

    private function handleFinishingIn(Request $request, $user, BarcodeService $barcodes, FinishingService $service): array
    {
        if (! $user?->can('trc_finishing.add')) {
            throw new \RuntimeException('Not authorized for finishing scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'garment' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered garment piece code.");
        }

        $record = $service->scanIn($barcode->barcodeable, $user);

        return ["Piece {$barcode->barcodeable->code} input to Finishing.", ['finishing_record_id' => $record->id]];
    }

    /**
     * Module 13 Screen 2 — carton_id names the already-open carton (chosen
     * on the web Carton Packing Station); the scanned code is the garment
     * piece going into it. Size-ratio/gate validation lives in
     * CartonService::scanGarmentIntoCarton() itself.
     */
    private function handleCartonPack(Request $request, $user, BarcodeService $barcodes, CartonService $service): array
    {
        if (! $user?->can('trc_carton.add')) {
            throw new \RuntimeException('Not authorized for carton packing scan.');
        }
        if (! $request->filled('carton_id')) {
            throw new \RuntimeException('carton_id is required for a carton packing scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'garment' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered garment piece code.");
        }

        $carton = TrcCarton::findOrFail($request->carton_id);
        $service->scanGarmentIntoCarton($carton, $barcode->barcodeable, $user);

        $carton->refresh();

        return ["Piece {$barcode->barcodeable->code} packed into carton {$carton->code}.", ['carton_code' => $carton->code, 'carton_status' => $carton->status]];
    }

    /**
     * Module 14 — receipt_id names the day's open FG receipt header
     * (created on the web when the receiving session starts); the
     * scanned code is the closed carton being received into a location.
     */
    private function handleFgReceive(Request $request, $user, BarcodeService $barcodes, FgReceiptService $service): array
    {
        if (! $user?->can('trc_fg_receipt.add')) {
            throw new \RuntimeException('Not authorized for FG receipt scan.');
        }
        if (! $request->filled('receipt_id') || ! $request->filled('location_id')) {
            throw new \RuntimeException('receipt_id and location_id are required for an FG receipt scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'carton' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered carton code.");
        }

        $receipt = TrcFgReceipt::findOrFail($request->receipt_id);
        $item = $service->receiveCarton($receipt, $barcode->barcodeable, (int) $request->location_id, $user);

        return ["Carton {$barcode->barcodeable->code} received into FG store.", ['fg_receipt_item_id' => $item->id]];
    }

    /**
     * Module 05 issue: job_id names the already-created embroidery/print
     * job (created on the web); the scanned code is the bundle being
     * issued into it. Only flags/gate-eligible bundles are accepted —
     * BundleStageGateService::assertIssuableToProcess() enforces both.
     */
    private function handlePartProcessIssue(Request $request, $user, BarcodeService $barcodes, PartProcessJobService $service): array
    {
        if (! $user?->can('trc_part_process.add')) {
            throw new \RuntimeException('Not authorized for embroidery/print issue scan.');
        }
        if (! $request->filled('job_id')) {
            throw new \RuntimeException('job_id is required for a part-process issue scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'bundle' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered bundle code.");
        }

        $job = TrcPartProcessJob::findOrFail($request->job_id);
        $item = $service->issueBundle($job, $barcode->barcodeable, $user);

        return ["Bundle {$barcode->barcodeable->bundle_no} issued to {$job->process_type} job {$job->job_no}.", ['job_no' => $job->job_no, 'issue_qty' => $item->issue_qty]];
    }

    /**
     * Module 05 receive: the whole remaining balance is received clean (no
     * loss/reject) in one tap — a loss/reject split still needs the web
     * form, same trim as the other quick-decision scans above.
     */
    private function handlePartProcessReceive(Request $request, $user, BarcodeService $barcodes, PartProcessJobService $service): array
    {
        if (! $user?->can('trc_part_process.receive')) {
            throw new \RuntimeException('Not authorized for embroidery/print receive scan.');
        }
        if (! $request->filled('job_id')) {
            throw new \RuntimeException('job_id is required for a part-process receive scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'bundle' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered bundle code.");
        }

        $item = TrcPartProcessJobItem::where('job_id', $request->job_id)
            ->where('bundle_id', $barcode->barcodeable->id)
            ->firstOrFail();

        $balance = $item->receivedBalance();
        if ($balance <= 0) {
            throw new \RuntimeException("Bundle {$barcode->barcodeable->bundle_no} has no remaining balance to receive on this job.");
        }

        $item = $service->receive($item, receiveQty: $balance, lossQty: 0, rejectQty: 0, user: $user);

        return ["Bundle {$barcode->barcodeable->bundle_no} received ({$balance} pcs) — status: {$item->status}.", ['status' => $item->status, 'job_item_id' => $item->id]];
    }

    /**
     * Module 05 QC: the whole remaining received-but-not-QC'd balance is
     * scored pass or reject in one tap, mirroring handleBundleQc() above —
     * a reject here subtracts back out of the bundle's ok_qty and can
     * reopen a replacement-cutting request, exactly like P6.
     */
    private function handlePartProcessQc(Request $request, $user, BarcodeService $barcodes, PartProcessQcService $service): array
    {
        if (! in_array($request->action, ['pass', 'reject'], true)) {
            throw new \RuntimeException("Unsupported stage/action combination \"{$request->stage}/{$request->action}\".");
        }
        if (! $user?->can('trc_part_process.qc')) {
            throw new \RuntimeException('Not authorized for embroidery/print QC scan.');
        }
        if (! $request->filled('job_id')) {
            throw new \RuntimeException('job_id is required for a part-process QC scan.');
        }

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'bundle' || ! $barcode->barcodeable) {
            throw new \RuntimeException("\"{$request->code}\" is not a registered bundle code.");
        }

        $item = TrcPartProcessJobItem::where('job_id', $request->job_id)
            ->where('bundle_id', $barcode->barcodeable->id)
            ->firstOrFail();

        $balance = $item->qcBalance();
        if ($balance <= 0) {
            throw new \RuntimeException("Bundle {$barcode->barcodeable->bundle_no} has no remaining balance to QC on this job.");
        }

        $inspection = $service->inspect($item, [
            'pass_qty' => $request->action === 'pass' ? $balance : 0,
            'reject_qty' => $request->action === 'reject' ? $balance : 0,
            'defects' => $request->input('defects', []),
        ], $user);

        return ["Bundle {$barcode->barcodeable->bundle_no} QC'd {$request->action} ({$balance} pcs).", ['inspection_id' => $inspection->id, 'result' => $inspection->result]];
    }
}
