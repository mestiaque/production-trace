@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('New Packing List') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">New Packing List</h5>
            <a href="{{ route('tracing.packing-lists.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.packing-lists.store') }}">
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
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pack Type <span class="text-danger">*</span></label>
                        <select name="pack_type" class="form-control" required>
                            <option value="solid_size">Solid Size</option>
                            <option value="solid_color">Solid Color</option>
                            <option value="ratio">Ratio</option>
                            <option value="assorted">Assorted</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Pack Date <span class="text-danger">*</span></label>
                        <input type="date" name="pack_date" class="form-control" value="{{ old('pack_date', now()->toDateString()) }}" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">Create Packing List</button>
            </form>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
