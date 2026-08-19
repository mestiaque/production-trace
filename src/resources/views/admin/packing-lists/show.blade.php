@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle($packingList->pl_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $packingList->pl_no }}</h5>
            <a href="{{ route('tracing.packing-lists.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="alert alert-{{ $packedQty >= $releasedQty && $releasedQty > 0 ? 'warning' : 'info' }} mb-3">
                <strong>Released for packing:</strong> {{ $releasedQty }} pcs — <strong>Packed:</strong> {{ $packedQty }} — <strong>Balance:</strong> {{ max(0, $releasedQty - $packedQty) }}
            </div>

            <div class="row">
                <div class="col-md-3 mb-2"><strong>Style/PO:</strong> {{ $packingList->planLine->planStyle->style_name ?? '' }} / {{ $packingList->planLine->po_number ?? '' }}</div>
                <div class="col-md-3 mb-2"><strong>Buyer:</strong> {{ $packingList->buyer->name ?? '-' }}</div>
                <div class="col-md-3 mb-2"><strong>Pack Type:</strong> {{ ucfirst(str_replace('_', ' ', $packingList->pack_type)) }}</div>
                <div class="col-md-3 mb-2"><strong>Status:</strong> <span class="badge p-1 text-white bg-{{ ['draft' => 'secondary', 'packing' => 'warning', 'completed' => 'success', 'shipped' => 'dark'][$packingList->status] ?? 'secondary' }}">{{ ucfirst($packingList->status) }}</span></div>
                <div class="col-md-3 mb-2"><strong>Total Cartons:</strong> {{ $packingList->total_cartons }}</div>
                <div class="col-md-3 mb-2"><strong>Total Qty:</strong> {{ $packingList->total_qty }}</div>
            </div>

            <div class="d-flex gap-2 mt-3">
                @can('trc_carton.add')
                    <form method="POST" action="{{ route('tracing.packing-lists.open-carton', $packingList) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-box-open"></i> Open New Carton</button>
                    </form>
                @endcan
                @can('trc_packing_list.add')
                    @if($packingList->status !== 'completed')
                        <form method="POST" action="{{ route('tracing.packing-lists.complete', $packingList) }}">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mark this packing list completed?')">Mark Completed</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </div>

    @if(in_array($packingList->pack_type, ['ratio', 'assorted']))
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0">Packing Ratio (per carton, by size)</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('tracing.packing-lists.ratios', $packingList) }}">
                    @csrf
                    <div class="row">
                        @foreach($sizesOptions as $i => $planLineSize)
                            @php $existing = $packingList->ratios->firstWhere('size_id', $planLineSize->size_id); @endphp
                            <div class="col-md-2 mb-3">
                                <label class="form-label">{{ $planLineSize->size->name ?? '-' }}</label>
                                <input type="hidden" name="ratios[{{ $i }}][size_id]" value="{{ $planLineSize->size_id }}">
                                <input type="number" name="ratios[{{ $i }}][ratio_qty]" min="1" class="form-control" value="{{ $existing->ratio_qty ?? 0 }}">
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm">Save Ratio</button>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Cartons</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Carton No</th><th>Code</th><th>Qty</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($packingList->cartons as $carton)
                        <tr>
                            <td>{{ $carton->carton_no }}</td>
                            <td>{{ $carton->code }}</td>
                            <td>{{ $carton->total_qty }}</td>
                            <td><span class="badge bg-{{ ['open' => 'warning', 'closed' => 'success', 'fg_received' => 'info', 'shipped' => 'dark'][$carton->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $carton->status)) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('tracing.cartons.show', $carton) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                @if($carton->status === 'closed')
                                    <a href="{{ route('tracing.cartons.label', $carton) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-print"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No cartons yet — open one above.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
