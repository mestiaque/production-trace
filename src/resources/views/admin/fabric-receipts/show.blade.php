@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabric Receipt ' . $receipt->receipt_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Fabric Receipt — {{ $receipt->receipt_no }}</h5>
            <div>
                @can('trc_fabric_receipt.delete')
                    <button type="button" class="btn btn-outline-danger btn-sm" data-toggle="modal" data-target="#deleteReceiptModal" data-action="{{ route('tracing.fabric-receipts.destroy', $receipt) }}"><i class="fa-solid fa-trash"></i> Delete</button>
                @endcan
                <a href="{{ route('tracing.fabric-receipts.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3"><strong>Challan No:</strong> {{ $receipt->challan_no ?? '-' }}</div>
                <div class="col-md-3"><strong>Supplier:</strong> {{ $receipt->supplier ?? '-' }}</div>
                <div class="col-md-3"><strong>Date:</strong> {{ optional($receipt->receipt_date)->format('d M Y') }}</div>
                @if($receipt->remarks)
                    <div class="col-12 mt-2"><strong>Remarks:</strong> {{ $receipt->remarks }}</div>
                @endif
            </div>

            @foreach($receipt->items as $item)
                <div class="card mb-3">
                    <div class="card-header">
                        <strong>{{ $item->fabric->fabric_code ?? '-' }}</strong> — {{ $item->planLine->planStyle->style_name ?? '' }} / {{ $item->planLine->po_number ?? '' }} / {{ $item->planLine->color->name ?? '' }}
                        <span class="badge bg-light text-dark ms-2">Lot: {{ $item->lot ?? '-' }}</span>
                        <span class="badge bg-light text-dark ms-2">Received: {{ $item->received_qty }} {{ $item->uom }}</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0">
                                <thead>
                                    <tr><th>Roll No</th><th>Code</th><th>Shade</th><th>Batch/Lot</th><th>Qty</th><th>Balance</th><th>Width</th><th>GSM</th><th>Location</th><th>QC Status</th><th class="text-end">Actions</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($item->rolls as $roll)
                                        <tr>
                                            <td>{{ $roll->roll_no }}</td>
                                            <td>{{ $roll->code }}</td>
                                            <td>{{ $roll->shade }}</td>
                                            <td>{{ $roll->batch_lot }}</td>
                                            <td>{{ $roll->qty }} {{ $roll->uom }}</td>
                                            <td>{{ $roll->balance_qty }}</td>
                                            <td>{{ $roll->width }}</td>
                                            <td>{{ $roll->gsm }}</td>
                                            <td>{{ $roll->location->name ?? '-' }}</td>
                                            <td>
                                                <span class="badge p-1 text-white bg-{{ ['pending' => 'secondary', 'pass' => 'success', 'hold' => 'warning', 'reject' => 'danger'][$roll->qc_status] ?? 'secondary' }}">
                                                    {{ ucfirst($roll->qc_status) }}
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('tracing.fabric-rolls.label', $roll) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Label"><i class="fa-solid fa-tag"></i></a>
                                                @can('trc_fabric_inspection.add')
                                                    @if($roll->qc_status === 'pending')
                                                        <a href="{{ route('tracing.fabric-inspections.create', ['roll_id' => $roll->id]) }}" class="btn btn-sm btn-outline-primary" title="Inspect (4-Point)"><i class="fa-solid fa-magnifying-glass"></i></a>
                                                    @endif
                                                @endcan
                                            </td>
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteReceiptModal', 'label' => 'fabric receipt'])
@endsection
