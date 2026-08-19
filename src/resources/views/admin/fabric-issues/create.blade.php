@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('New Fabric Issue') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">New Fabric Issue (to Cutting)</h5>
            <a href="{{ route('tracing.fabric-issues.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('tracing.fabric-issues.create') }}" class="row g-2 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Plan Line (Style/PO/Color) <span class="text-danger">*</span></label>
                    <select name="plan_line_id" class="form-control trc-select2" onchange="this.form.submit()">
                        <option value="">— Select to load issuable rolls —</option>
                        @foreach($planLinesOptions as $pl)
                            <option value="{{ $pl->id }}" @selected($selectedPlanLineId == $pl->id)>{{ $pl->planStyle->style_name ?? '' }} / {{ $pl->po_number }} / {{ $pl->color->name ?? '' }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            @if($selectedPlanLineId)
                @if($issuableRolls->isEmpty())
                    <div class="alert alert-warning">No QC-passed rolls with balance available for this plan line.</div>
                @else
                    <form method="POST" action="{{ route('tracing.fabric-issues.store') }}">
                        @csrf
                        <input type="hidden" name="plan_line_id" value="{{ $selectedPlanLineId }}">

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Issue Date <span class="text-danger">*</span></label>
                                <input type="date" name="issue_date" class="form-control" value="{{ old('issue_date', now()->toDateString()) }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Remarks</label>
                                <input type="text" name="remarks" class="form-control" value="{{ old('remarks') }}">
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle">
                                <thead><tr><th style="width:40px"></th><th>Roll No</th><th>Code</th><th>Shade</th><th>Balance</th><th style="width:140px">Issue Qty</th></tr></thead>
                                <tbody>
                                    @foreach($issuableRolls as $index => $roll)
                                        <tr>
                                            <td><input type="checkbox" class="roll-check" data-index="{{ $index }}"></td>
                                            <td>{{ $roll->roll_no }}</td>
                                            <td>{{ $roll->code }}</td>
                                            <td>{{ $roll->shade }}</td>
                                            <td>{{ $roll->balance_qty }} {{ $roll->uom }}</td>
                                            <td>
                                                <input type="hidden" name="items[{{ $index }}][fabric_roll_id]" value="{{ $roll->id }}" disabled class="roll-input-{{ $index }}">
                                                <input type="number" step="0.0001" min="0.0001" max="{{ $roll->balance_qty }}" class="form-control form-control-sm roll-qty roll-input-{{ $index }}" name="items[{{ $index }}][issued_qty]" value="{{ $roll->balance_qty }}" disabled>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <button type="submit" class="btn btn-primary mt-3">Create Fabric Issue</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@push('js')
<script>
    document.querySelectorAll('.roll-check').forEach(function (cb) {
        cb.addEventListener('change', function () {
            document.querySelectorAll('.roll-input-' + this.dataset.index).forEach(function (input) {
                input.disabled = !cb.checked;
            });
        });
    });
</script>
@endpush
@endsection
