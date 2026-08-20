<?php

namespace ME\ProductionTrace\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use ME\ProductionTrace\Models\TrcApiIdempotencyKey;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Services\BarcodeService;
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
 * This endpoint covers the two highest-frequency floor actions a
 * handheld device actually performs many times a minute — sewing output
 * scan (P8) and sewing QC (P9) — as the concrete, working implementation
 * of the {code, stage, action} contract the spec defines; adding another
 * stage/action pair later is a small `match()` addition here, not a new
 * endpoint.
 */
class TrcScanApiController extends Controller
{
    public function scan(
        Request $request,
        BarcodeService $barcodes,
        SewingOutputService $sewingOutput,
        SewingQcService $sewingQc,
    ): JsonResponse {
        $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'stage' => ['required', 'string'],
            'action' => ['required', 'string'],
            'line_id' => ['nullable', 'integer'],
            'operator_id' => ['nullable', 'integer'],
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
                $request->stage === 'sewing' && $request->action === 'out' => $this->handleSewingOutput($request, $user, $barcodes, $sewingOutput),
                $request->stage === 'sewing_qc' => $this->handleSewingQc($request, $user, $barcodes, $sewingQc),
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
}
