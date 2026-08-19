@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Sewing QC — Endline Scan') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Sewing QC — Endline Scan</h5></div>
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
                <form method="POST" action="{{ route('tracing.sewing-qc.endline.store') }}">
                    @csrf
                    <input type="hidden" name="line_id" value="{{ $lineId }}">
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Scan Garment Piece</label>
                            <input type="text" name="garment_code" id="garmentCode" class="form-control" autofocus autocomplete="off" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Action</label>
                            <select name="action" class="form-control" required>
                                <option value="pass">Pass</option>
                                <option value="pass_after_rework">Pass (returning from rework)</option>
                                <option value="rework">Rework</option>
                                <option value="reject">Reject</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Defect Type</label>
                            <select name="defects[0][defect_type_id]" class="form-control">
                                <option value="">— None —</option>
                                @foreach($defectTypesOptions as $dt)
                                    <option value="{{ $dt->id }}">{{ $dt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label">Qty</label>
                            <input type="number" name="defects[0][qty]" min="1" value="1" class="form-control">
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-primary w-100">Save</button>
                        </div>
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
