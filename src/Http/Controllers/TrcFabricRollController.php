<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcFabricRoll;

class TrcFabricRollController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_fabric_receipt.list');

        $rolls = TrcFabricRoll::query()
            ->with(['receiptItem.fabric', 'planLine.color', 'planLine.planStyle'])
            ->when($request->filled('search'), fn ($q) => $q->where('roll_no', 'like', '%' . $request->search . '%')->orWhere('code', 'like', '%' . $request->search . '%'))
            ->when($request->filled('qc_status'), fn ($q) => $q->where('qc_status', $request->qc_status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.fabric-rolls.index', compact('rolls'));
    }
}
