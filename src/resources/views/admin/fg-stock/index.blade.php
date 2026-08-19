@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('FG Stock Report') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header"><h5 class="mb-0">FG Stock Report</h5></div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="location_id" class="form-control" onchange="this.form.submit()">
                        <option value="">— All Locations —</option>
                        @foreach($locationsOptions as $loc)
                            <option value="{{ $loc->id }}" @selected(request('location_id') == $loc->id)>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead><tr><th>Style/PO</th><th>Color</th><th>Size</th><th>Location</th><th>Carton Qty</th><th>Piece Qty</th></tr></thead>
                    <tbody>
                        @forelse($stock as $row)
                            <tr>
                                <td>{{ $row->planLine->planStyle->style_name ?? '' }} / {{ $row->planLine->po_number ?? '' }}</td>
                                <td>{{ $row->color->name ?? $row->planLine->color->name ?? '-' }}</td>
                                <td>{{ $row->size->name ?? '-' }}</td>
                                <td>{{ $row->location->name ?? '-' }}</td>
                                <td>{{ $row->carton_qty }}</td>
                                <td>{{ $row->piece_qty }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No FG stock recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $stock->links() }}
        </div>
    </div>
</div>
@endsection
