<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcFinishingRecord;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\FinishingService;

/**
 * work/prompt2.md §6 Module 09 — Input scan → sub-step checklist →
 * output scan → defect/rework/reject capture.
 */
class TrcFinishingController extends Controller
{
    public function index(): View
    {
        $this->authorize('trc_finishing.add');

        return view('production-trace::admin.finishing.index');
    }

    public function scanIn(Request $request, BarcodeService $barcodes, FinishingService $finishing): RedirectResponse
    {
        $this->authorize('trc_finishing.add');

        $request->validate(['code' => ['required', 'string', 'max:64']]);

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'garment' || ! $barcode->barcodeable) {
            return redirect()->route('tracing.finishing.index')->with('error', "\"{$request->code}\" is not a registered garment piece code.");
        }

        try {
            $record = $finishing->scanIn($barcode->barcodeable, $request->user());
        } catch (\RuntimeException $e) {
            return redirect()->route('tracing.finishing.index')->with('error', $e->getMessage());
        }

        return redirect()->route('tracing.finishing.records.show', $record);
    }

    public function show(TrcFinishingRecord $record): View
    {
        $this->authorize('trc_finishing.add');

        $record->load('garmentUnit');
        $defectTypesOptions = TrcDefectType::query()->active()->stage('finishing')->orderBy('name')->get();

        return view('production-trace::admin.finishing.show', compact('record', 'defectTypesOptions'));
    }

    public function updateChecklist(TrcFinishingRecord $record, Request $request, FinishingService $finishing): RedirectResponse
    {
        $this->authorize('trc_finishing.add');

        $request->validate([
            'metal_detect_result' => ['nullable', 'string', 'in:pass,fail'],
        ]);

        $data = $request->only(['thread_trimmed', 'measured', 'pressed', 'metal_detection_done', 'metal_detect_result', 'poly_ready']);
        foreach (['thread_trimmed', 'measured', 'pressed', 'metal_detection_done', 'poly_ready'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        try {
            $finishing->updateChecklist($record, $data, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Checklist updated.');
    }

    public function clearMetalBlock(TrcFinishingRecord $record, Request $request, FinishingService $finishing): RedirectResponse
    {
        $this->authorize('trc_finishing.clear_metal');

        try {
            $finishing->clearMetalBlock($record, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Metal block cleared.');
    }

    public function scanOut(TrcFinishingRecord $record, Request $request, FinishingService $finishing): RedirectResponse
    {
        $this->authorize('trc_finishing.add');

        $request->validate([
            'result' => ['required', 'string', 'in:pass,rework,reject'],
            'defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'remarks' => ['nullable', 'string'],
        ]);

        try {
            $finishing->scanOut($record, $request->only(['result', 'defect_type_id', 'remarks']), $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('tracing.finishing.index')->with('success', "Piece {$record->garmentUnit->code} recorded as \"{$request->result}\".");
    }
}
