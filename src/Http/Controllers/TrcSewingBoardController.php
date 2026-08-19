<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcSewingHourlyTarget;

/**
 * work/prompt2.md §6 Module 06 Screen C — hour slots × lines grid of
 * target vs output, efficiency %. achieved_qty is kept live by
 * SewingOutputService on every garment scan; this controller only reads
 * it plus lets a supervisor set target_qty per line/hour.
 */
class TrcSewingBoardController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_sewing_board.view');

        $date = $request->query('date', now()->toDateString());
        $lines = TrcLine::query()->active()->orderBy('name')->get();

        $targets = TrcSewingHourlyTarget::where('date', $date)->get()->groupBy('line_id');

        return view('production-trace::admin.sewing-board.index', compact('lines', 'date', 'targets'));
    }

    public function setTarget(Request $request): RedirectResponse
    {
        $this->authorize('trc_sewing_board.edit');

        $request->validate([
            'line_id' => ['required', 'integer', 'exists:trc_lines,id'],
            'date' => ['required', 'date'],
            'hour_slot' => ['required', 'integer', 'min:1', 'max:12'],
            'target_qty' => ['required', 'integer', 'min:0'],
        ]);

        $target = TrcSewingHourlyTarget::firstOrNew([
            'line_id' => $request->line_id,
            'date' => $request->date,
            'hour_slot' => $request->hour_slot,
        ]);
        $target->target_qty = $request->target_qty;
        $target->set_by = $request->user()->id;
        $target->save();

        return back()->with('success', 'Target updated.');
    }
}
