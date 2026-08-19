@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('New Shipment') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">New Shipment</h5>
            <a href="{{ route('tracing.shipments.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.shipments.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-5 mb-3">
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
                        <label class="form-label">Invoice No</label>
                        <input type="text" name="invoice_no" class="form-control" value="{{ old('invoice_no') }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">LC No</label>
                        <input type="text" name="lc_no" class="form-control" value="{{ old('lc_no') }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">BL No</label>
                        <input type="text" name="bl_no" class="form-control" value="{{ old('bl_no') }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Ex-Factory Date</label>
                        <input type="date" name="ex_factory_date" class="form-control" value="{{ old('ex_factory_date') }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Shipment Date</label>
                        <input type="date" name="shipment_date" class="form-control" value="{{ old('shipment_date') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Destination</label>
                        <input type="text" name="destination" class="form-control" value="{{ old('destination') }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">Create Shipment</button>
            </form>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
