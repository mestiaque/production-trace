@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Sewing — Bundle Input Scan') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Sewing — Bundle Input Scan</h5></div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Line</label>
                    <select name="line_id" class="form-control" onchange="this.form.submit()">
                        <option value="">— Select Line —</option>
                        @foreach($linesOptions as $line)
                            <option value="{{ $line->id }}" @selected($lineId == $line->id)>{{ $line->name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            @if($lineId)
                <form method="POST" action="{{ route('tracing.sewing-inputs.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <input type="hidden" name="line_id" value="{{ $lineId }}">
                    <div class="col-md-4">
                        <label class="form-label">Operator Card</label>
                        <input type="text" name="operator_code" id="operatorCode" class="form-control" value="{{ $operatorCode }}" autocomplete="off" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Scan Bundle</label>
                        <input type="text" name="bundle_code" id="bundleCode" class="form-control" autofocus autocomplete="off" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-arrow-right-to-bracket"></i> Input</button>
                    </div>
                </form>
            @else
                <div class="text-muted">Select a line to start scanning.</div>
            @endif
        </div>
    </div>

    @if($lineId)
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Today's Inputs on this Line</h6></div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead><tr><th>Bundle</th><th>Style/PO</th><th>Qty</th><th>Time</th></tr></thead>
                    <tbody>
                        @forelse($todaysInputs as $input)
                            <tr>
                                <td>{{ $input->bundle->bundle_no ?? '-' }}</td>
                                <td>{{ $input->planLine->planStyle->style_name ?? '' }} / {{ $input->planLine->po_number ?? '' }}</td>
                                <td>{{ $input->input_qty }}</td>
                                <td>{{ $input->scanned_at?->format('H:i:s') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No inputs yet today.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@push('js')
<script>
    document.getElementById('bundleCode')?.focus();
</script>
@endpush
@endsection
