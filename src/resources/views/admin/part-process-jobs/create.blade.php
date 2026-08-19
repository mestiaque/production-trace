@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('New Part Process Job') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">New Embroidery / Print Job</h5>
            <a href="{{ route('tracing.part-process-jobs.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.part-process-jobs.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Process Type <span class="text-danger">*</span></label>
                        <select name="process_type" class="form-control" required>
                            <option value="embroidery" @selected(old('process_type') === 'embroidery')>Embroidery</option>
                            <option value="print" @selected(old('process_type') === 'print')>Print</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Plan Line (Style/PO/Color) <span class="text-danger">*</span></label>
                        <select name="plan_line_id" class="form-control trc-select2" required>
                            <option value="">— Select —</option>
                            @foreach($planLinesOptions as $line)
                                <option value="{{ $line->id }}" @selected(old('plan_line_id') == $line->id)>
                                    {{ $line->planStyle->style_name ?? '' }} / {{ $line->po_number }} / {{ $line->color->name ?? '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">In-house?</label>
                        <select name="is_inhouse" id="isInhouse" class="form-control">
                            <option value="0" @selected(old('is_inhouse') == '0')>No — Vendor</option>
                            <option value="1" @selected(old('is_inhouse') == '1')>Yes — In-house</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3" id="vendorField">
                        <label class="form-label">Vendor</label>
                        <select name="vendor_id" class="form-control trc-select2">
                            <option value="">— Select —</option>
                            @foreach($vendorsOptions as $vendor)
                                <option value="{{ $vendor->id }}" @selected(old('vendor_id') == $vendor->id)>{{ $vendor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Issue Date <span class="text-danger">*</span></label>
                        <input type="date" name="issue_date" class="form-control" value="{{ old('issue_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Expected Return Date</label>
                        <input type="date" name="expected_return_date" class="form-control" value="{{ old('expected_return_date') }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">Create Job</button>
            </form>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@push('js')
<script>
    (function () {
        const inhouse = document.getElementById('isInhouse');
        const vendorField = document.getElementById('vendorField');
        function toggle() { vendorField.style.display = inhouse.value === '1' ? 'none' : ''; }
        inhouse.addEventListener('change', toggle);
        toggle();
    })();
</script>
@endpush
@endsection
