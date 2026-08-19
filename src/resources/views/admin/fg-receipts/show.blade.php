@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle($receipt->receipt_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $receipt->receipt_no }}</h5>
            <a href="{{ route('tracing.fg-receipts.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            @can('trc_fg_receipt.add')
                <form method="POST" action="{{ route('tracing.fg-receipts.scan', $receipt) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Location / Bin</label>
                        <select name="location_id" class="form-control trc-select2" required>
                            <option value="">— Select —</option>
                            @foreach($locationsOptions as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Scan Carton</label>
                        <input type="text" name="code" class="form-control" autofocus autocomplete="off" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-arrow-down"></i> Receive</button>
                    </div>
                </form>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Cartons Received</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Carton Code</th><th>Style/PO</th><th>Qty</th><th>Location</th></tr></thead>
                <tbody>
                    @forelse($receipt->items as $item)
                        <tr>
                            <td>{{ $item->carton->code }}</td>
                            <td>{{ $item->carton->packingList->planLine->planStyle->style_name ?? '' }} / {{ $item->carton->packingList->planLine->po_number ?? '' }}</td>
                            <td>{{ $item->carton->total_qty }}</td>
                            <td>{{ $item->location->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No cartons received yet — scan one above.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
