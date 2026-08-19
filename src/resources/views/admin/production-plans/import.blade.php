@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Import Production Plan') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Import Production Plan</h5>
            <a href="{{ route('tracing.production-plans.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <strong>Expected columns</strong> (first row = headers, any order, exact names below):<br>
                <code>style_name, style_no, po_number, color_name, fabric_code, sample_rcv_status, trim_card_rcv_status,
                {{ '<one column per size in the chosen Size Group, e.g. xs, s, m, l, xl, 2xl, 3xl>' }},
                sample_send_date, pp_meeting_date, plan_cut_date, plan_cut_close_date, sewing_start_date, sewing_close_date,
                finishing_start_date, finishing_close_date, fri_date, shipment_date, remarks</code>
                <div class="mt-1">Rows sharing the same <code>style_name</code> + <code>style_no</code> are grouped into one style block; each row becomes one PO/Color line.</div>
            </div>

            <form method="POST" action="{{ route('tracing.production-plans.import.preview') }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Buyer <span class="text-danger">*</span></label>
                        <select name="buyer_id" class="form-control trc-select2" required>
                            <option value="">— Select —</option>
                            @foreach($buyersOptions as $b)
                                <option value="{{ $b->id }}" @selected(old('buyer_id') == $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Product <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-control trc-select2" required>
                            <option value="">— Select —</option>
                            @foreach($productsOptions as $p)
                                <option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Season</label>
                        <select name="season_id" class="form-control trc-select2">
                            <option value="">— Select —</option>
                            @foreach($seasonsOptions as $s)
                                <option value="{{ $s->id }}" @selected(old('season_id') == $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Up Date <span class="text-danger">*</span></label>
                        <input type="date" name="up_date" class="form-control" value="{{ old('up_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Order Ref</label>
                        <input type="text" name="order_ref" class="form-control" value="{{ old('order_ref') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Size Group <span class="text-danger">*</span></label>
                        <select name="size_group_id" class="form-control trc-select2" required>
                            <option value="">— Select —</option>
                            @foreach($sizeGroupsOptions as $sg)
                                <option value="{{ $sg->id }}" @selected(old('size_group_id') == $sg->id)>{{ $sg->name }} ({{ $sg->items->pluck('size.name')->filter()->join(', ') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Excel/CSV File <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Parse & Preview</button>
            </form>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
