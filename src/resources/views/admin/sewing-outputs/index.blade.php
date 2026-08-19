@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Sewing — Piece Output Scan') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Sewing — Piece Output Scan</h5></div>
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
                <form method="POST" action="{{ route('tracing.sewing-outputs.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <input type="hidden" name="line_id" value="{{ $lineId }}">
                    <div class="col-md-4">
                        <label class="form-label">Operator Card</label>
                        <input type="text" name="operator_code" id="operatorCode" class="form-control" value="{{ $operatorCode }}" autocomplete="off" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Scan Garment Piece</label>
                        <input type="text" name="garment_code" id="garmentCode" class="form-control" autofocus autocomplete="off" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-check"></i> Register</button>
                    </div>
                </form>
            @else
                <div class="text-muted">Select a line to start scanning.</div>
            @endif
        </div>
    </div>
</div>

@push('js')
<script>
    document.getElementById('garmentCode')?.focus();
</script>
@endpush
@endsection
