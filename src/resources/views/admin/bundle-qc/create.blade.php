@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Bundle QC — ' . $bundle->bundle_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Bundle QC — {{ $bundle->bundle_no }}</h5>
            <a href="{{ route('tracing.bundle-qc.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Scan Another</a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-2"><strong>Cutting:</strong> {{ $bundle->cutting->cut_no ?? '-' }}</div>
                <div class="col-md-3 mb-2"><strong>Part:</strong> {{ $bundle->part->name ?? '-' }}</div>
                <div class="col-md-3 mb-2"><strong>Size:</strong> {{ $bundle->size->name ?? '-' }}</div>
                <div class="col-md-3 mb-2"><strong>Bundle Qty:</strong> {{ $bundle->bundle_qty }}</div>
                <div class="col-md-3 mb-2"><strong>OK Qty:</strong> {{ $bundle->ok_qty }}</div>
                <div class="col-md-3 mb-2"><strong>Reject Qty:</strong> {{ $bundle->reject_qty }}</div>
                <div class="col-md-3 mb-2"><strong>Replaced Qty:</strong> {{ $bundle->replaced_qty }}</div>
                <div class="col-md-3 mb-2"><strong>Status:</strong> {{ ucfirst($bundle->status) }}</div>
            </div>

            @if(! $bundle->isComplete())
                <div class="alert alert-danger fw-bold mb-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    INCOMPLETE — shortage {{ $bundle->shortageQty() }} pcs.
                </div>
            @endif

            @if($openReplacement)
                <div class="alert alert-info mt-3 mb-0">
                    Open replacement cutting <strong>{{ $openReplacement->ref_no }}</strong> — cut {{ $openReplacement->cut_qty }} pcs, received {{ $openReplacement->received_qty }} pcs so far.
                    This inspection's pass qty will be received against that request.
                </div>
            @endif
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0">Record Inspection (balance available: {{ $balance }} pcs)</h6></div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.bundle-qc.store') }}">
                @csrf
                <input type="hidden" name="bundle_id" value="{{ $bundle->id }}">

                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Inspection Date <span class="text-danger">*</span></label>
                        <input type="date" name="inspection_date" class="form-control" value="{{ old('inspection_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Pass Qty <span class="text-danger">*</span></label>
                        <input type="number" min="0" name="pass_qty" class="form-control" value="{{ old('pass_qty', 0) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Reject Qty <span class="text-danger">*</span></label>
                        <input type="number" min="0" name="reject_qty" class="form-control" value="{{ old('reject_qty', 0) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Rework Qty</label>
                        <input type="number" min="0" name="rework_qty" class="form-control" value="{{ old('rework_qty', 0) }}">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks') }}</textarea>
                </div>

                <hr>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">Defects</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-line-items-add="def"><i class="fa-solid fa-plus"></i> Add Defect</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead><tr><th style="min-width:180px">Defect Type</th><th style="width:100px">Qty</th><th style="min-width:160px">Remarks</th><th style="width:40px"></th></tr></thead>
                        <tbody id="defRowsBody"></tbody>
                    </table>
                </div>

                <template id="defRowTemplate">
                    <tr>
                        <td>
                            <select name="defects[__INDEX__][defect_type_id]" class="form-control trc-select2">
                                <option value="">— Select —</option>
                                @foreach($defectTypesOptions as $dt)
                                    <option value="{{ $dt->id }}">{{ $dt->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="number" min="1" name="defects[__INDEX__][qty]" class="form-control" value="1"></td>
                        <td><input type="text" name="defects[__INDEX__][remarks]" class="form-control"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" data-line-items-remove><i class="fa-solid fa-xmark"></i></button></td>
                    </tr>
                </template>

                <button type="submit" class="btn btn-primary mt-3">Save Inspection</button>
            </form>
        </div>
    </div>

    @if($bundle->qcInspections->isNotEmpty())
        <div class="card">
            <div class="card-header"><h6 class="mb-0">QC History</h6></div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead><tr><th>Date</th><th>Pass</th><th>Reject</th><th>Rework</th><th>Result</th><th>Replacement Pass?</th><th>Inspector</th></tr></thead>
                    <tbody>
                        @foreach($bundle->qcInspections->sortByDesc('id') as $insp)
                            <tr>
                                <td>{{ $insp->inspection_date?->format('Y-m-d') }}</td>
                                <td>{{ $insp->pass_qty }}</td>
                                <td>{{ $insp->reject_qty }}</td>
                                <td>{{ $insp->rework_qty }}</td>
                                <td>{{ ucfirst($insp->result) }}</td>
                                <td>{{ $insp->is_replacement_pass ? 'Yes' : 'No' }}</td>
                                <td>{{ $insp->inspector?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@include('production-trace::admin.partials.select2-init')
@include('production-trace::admin.partials.line-items-script')
@endsection
