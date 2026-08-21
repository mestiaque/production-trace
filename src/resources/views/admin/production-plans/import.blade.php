@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Import Production Plan') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Import Production Plan — from Merchandising POs</h5>
            <a href="{{ route('tracing.production-plans.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="alert alert-info mb-3">
                Pick a Buyer to list their open Purchase Orders from Merchandising, select the POs to bring in, then Preview & Commit.
                Each PO's color/size breakdown is pulled directly from Merchandising — no file upload needed.
            </div>

            <form method="GET" action="{{ route('tracing.production-plans.import.create') }}" class="row g-2 mb-3">
                <div class="col-md-4">
                    <select name="buyer_id" class="form-control trc-select2" onchange="this.form.submit()" required>
                        <option value="">— Select Buyer —</option>
                        @foreach($buyersOptions as $b)
                            <option value="{{ $b->id }}" @selected($selectedBuyerId == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i> Load POs</button>
                </div>
            </form>

            @if($selectedBuyerId)
                <form method="POST" action="{{ route('tracing.production-plans.import.preview') }}">
                    @csrf
                    <input type="hidden" name="buyer_id" value="{{ $selectedBuyerId }}">

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Product <span class="text-danger">*</span></label>
                            <select name="product_id" class="form-control trc-select2" required>
                                <option value="">— Select —</option>
                                @foreach($productsOptions as $p)
                                    <option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Season</label>
                            <select name="season_id" class="form-control trc-select2">
                                <option value="">— Select —</option>
                                @foreach($seasonsOptions as $s)
                                    <option value="{{ $s->id }}" @selected(old('season_id') == $s->id)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Up Date <span class="text-danger">*</span></label>
                            <input type="date" name="up_date" class="form-control" value="{{ old('up_date', now()->toDateString()) }}" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Order Ref</label>
                            <input type="text" name="order_ref" class="form-control" value="{{ old('order_ref') }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Size Group <span class="text-danger">*</span></label>
                            <select name="size_group_id" class="form-control trc-select2" required>
                                <option value="">— Select —</option>
                                @foreach($sizeGroupsOptions as $sg)
                                    <option value="{{ $sg->id }}" @selected(old('size_group_id') == $sg->id)>{{ $sg->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th style="width:40px;"><input type="checkbox" onclick="document.querySelectorAll('.trc-order-check').forEach(c=>c.checked=this.checked)"></th>
                                    <th>PO Number</th>
                                    <th>Style</th>
                                    <th>Delivery Date</th>
                                    <th>Colors / Sizes</th>
                                    <th>Order Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ordersOptions as $order)
                                    <tr>
                                        <td><input type="checkbox" class="trc-order-check" name="order_ids[]" value="{{ $order->id }}"></td>
                                        <td>{{ $order->po_number }}</td>
                                        <td>{{ $order->style->name ?? $order->description ?? '-' }} @if($order->style?->style_no) ({{ $order->style->style_no }}) @endif</td>
                                        <td>{{ $order->delivery_date?->format('Y-m-d') ?? '-' }}</td>
                                        <td>{{ $order->items->pluck('color.name')->filter()->unique()->implode(', ') ?: '-' }}</td>
                                        <td>{{ $order->items->sum('qty') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">No un-imported POs found for this buyer.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" class="btn btn-primary">Preview Selected POs</button>
                </form>
            @endif
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
