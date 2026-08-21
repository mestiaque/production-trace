<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use ME\MerchandisingTrace\Models\Size;
use ME\ProductionTrace\Http\Requests\TrcSizeGroupRequest;
use ME\ProductionTrace\Models\TrcSizeGroup;

class TrcSizeGroupController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_size_group.list');

        $sizeGroups = TrcSizeGroup::query()
            ->with('items.size')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $sizesOptions = Size::query()->active()->orderBy('sort_order')->orderBy('name')->get();

        return view('production-trace::admin.size-groups.index', compact('sizeGroups', 'sizesOptions'));
    }

    public function store(TrcSizeGroupRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $group = TrcSizeGroup::create([
                'name' => $data['name'],
                'is_active' => $data['is_active'] ?? true,
                'created_by' => auth()->id(),
            ]);

            foreach ($data['items'] ?? [] as $item) {
                $group->items()->create($item);
            }
        });

        return back()->with('success', 'Size group created successfully.');
    }

    public function update(TrcSizeGroupRequest $request, TrcSizeGroup $sizeGroup): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $sizeGroup) {
            $sizeGroup->update([
                'name' => $data['name'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $sizeGroup->items()->delete();
            foreach ($data['items'] ?? [] as $item) {
                $sizeGroup->items()->create($item);
            }
        });

        return back()->with('success', 'Size group updated successfully.');
    }

    public function destroy(TrcSizeGroup $sizeGroup): RedirectResponse
    {
        $this->authorize('trc_size_group.delete');

        $sizeGroup->delete();

        return back()->with('success', 'Size group deleted successfully.');
    }
}
