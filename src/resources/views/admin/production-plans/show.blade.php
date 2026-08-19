@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Plan ' . $plan->plan_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Plan — {{ $plan->plan_no }}</h5>
            <div>
                @can('trc_production_plan.view')
                    <a href="{{ route('tracing.production-plans.labels', $plan) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-list"></i> Piece List</a>
                    @if($plan->generatedGarmentUnitsCount() > 0)
                        <a href="{{ route('tracing.production-plans.labels.pdf', $plan) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-tags"></i> Print Labels (PDF)</a>
                    @endif
                @endcan
                @can('trc_production_plan.edit')
                    @if($plan->status === 'draft')
                        <a href="{{ route('tracing.production-plans.edit', $plan) }}" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                    @endif
                @endcan
                @can('trc_production_plan.approve')
                    @if($plan->status === 'draft')
                        <form method="POST" action="{{ route('tracing.production-plans.confirm', $plan) }}" class="d-inline" onsubmit="return confirm('Confirm this plan? This generates a unique garment-piece code for every ordered quantity and locks the size columns.');">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-check"></i> Confirm Plan</button>
                        </form>
                    @endif
                @endcan
                <a href="{{ route('tracing.production-plans.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3"><strong>Buyer:</strong> {{ $plan->buyer->name ?? '-' }}</div>
                <div class="col-md-3"><strong>Product:</strong> {{ $plan->product->name ?? '-' }}</div>
                <div class="col-md-2"><strong>Season:</strong> {{ $plan->season->name ?? '-' }}</div>
                <div class="col-md-2"><strong>Up Date:</strong> {{ optional($plan->up_date)->format('d M Y') }}</div>
                <div class="col-md-2">
                    <strong>Status:</strong>
                    <span class="badge p-1 text-white bg-{{ ['draft' => 'secondary', 'confirmed' => 'success', 'in_production' => 'primary', 'closed' => 'dark', 'cancelled' => 'danger'][$plan->status] ?? 'secondary' }}">
                        {{ ucfirst(str_replace('_', ' ', $plan->status)) }}
                    </span>
                </div>
                <div class="col-md-3"><strong>Order Ref:</strong> {{ $plan->order_ref ?? '-' }}</div>
                <div class="col-md-3"><strong>Size Group:</strong> {{ $plan->sizeGroup->name ?? '-' }}</div>
                <div class="col-md-3"><strong>Total Order Qty:</strong> {{ $plan->totalOrderQty() }}</div>
                <div class="col-md-3"><strong>Garment Codes Generated:</strong> {{ $plan->generatedGarmentUnitsCount() }}</div>
                @if($plan->remarks)
                    <div class="col-12 mt-2"><strong>Remarks:</strong> {{ $plan->remarks }}</div>
                @endif
            </div>

            @foreach($plan->styles as $style)
                @php $sizeIds = $plan->sizeGroup->items->pluck('size_id'); @endphp
                <div class="card mb-3">
                    <div class="card-header">
                        <strong>{{ $style->style_name }}</strong> @if($style->style_no) — {{ $style->style_no }} @endif
                        <span class="badge bg-light text-dark ms-2">Styling: {{ ucfirst($style->styling_confirmed) }}</span>
                        @if($style->styling_note)
                            <div class="text-muted small mt-1">{{ $style->styling_note }}</div>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>PO Number</th><th>Color</th><th>Fabric</th>
                                        @foreach($plan->sizeGroup->items as $item)
                                            <th>{{ $item->size->name ?? '?' }}</th>
                                        @endforeach
                                        <th>Total</th><th>Cut</th><th>Sewn</th><th>Finished</th><th>Passed</th><th>Approved</th><th>Packed</th><th>Shipped</th><th>Reject</th>
                                        <th>PCD</th><th>Sewing Start</th><th>FRI</th><th>Shipment</th><th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($style->lines as $line)
                                        @php $sizesById = $line->sizes->keyBy('size_id'); @endphp
                                        <tr>
                                            <td>{{ $line->po_number }}</td>
                                            <td>{{ $line->color->name ?? '-' }}</td>
                                            <td>{{ $line->fabric->fabric_code ?? $line->fabric_code ?? '-' }}</td>
                                            @foreach($sizeIds as $sizeId)
                                                <td>{{ $sizesById->get($sizeId)?->order_qty ?? 0 }}</td>
                                            @endforeach
                                            <td class="fw-bold">{{ $line->total_order_qty }}</td>
                                            <td>{{ $line->sizes->sum('cut_qty') }}</td>
                                            <td>{{ $line->sizes->sum('sewn_qty') }}</td>
                                            <td>{{ $line->sizes->sum('finished_qty') }}</td>
                                            <td>{{ $line->sizes->sum('passed_qty') }}</td>
                                            <td>{{ $line->sizes->sum('approved_qty') }}</td>
                                            <td>{{ $line->sizes->sum('packed_qty') }}</td>
                                            <td>{{ $line->sizes->sum('shipped_qty') }}</td>
                                            <td>{{ $line->sizes->sum('reject_qty') }}</td>
                                            <td>{{ optional($line->plan_cut_date)->format('d M') }}</td>
                                            <td>{{ optional($line->sewing_start_date)->format('d M') }}</td>
                                            <td>{{ optional($line->fri_date)->format('d M') }}</td>
                                            <td>{{ optional($line->shipment_date)->format('d M') }}</td>
                                            <td>{{ ucfirst(str_replace('_', ' ', $line->status)) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
