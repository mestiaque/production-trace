@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabric Issue ' . $issue->issue_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Fabric Issue — {{ $issue->issue_no }}</h5>
            <a href="{{ route('tracing.fabric-issues.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4"><strong>Plan Line:</strong> {{ $issue->planLine->planStyle->style_name ?? '' }} / {{ $issue->planLine->po_number ?? '' }} / {{ $issue->planLine->color->name ?? '' }}</div>
                <div class="col-md-3"><strong>Date:</strong> {{ optional($issue->issue_date)->format('d M Y') }}</div>
                <div class="col-md-3"><strong>Issued By:</strong> {{ $issue->issuedBy->name ?? '-' }}</div>
                @if($issue->remarks)
                    <div class="col-12 mt-2"><strong>Remarks:</strong> {{ $issue->remarks }}</div>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead><tr><th>Roll No</th><th>Code</th><th>Fabric</th><th>Issued Qty</th></tr></thead>
                    <tbody>
                        @foreach($issue->items as $item)
                            <tr>
                                <td>{{ $item->roll->roll_no ?? '-' }}</td>
                                <td>{{ $item->roll->code ?? '-' }}</td>
                                <td>{{ $item->roll->receiptItem->fabric->fabric_code ?? '-' }}</td>
                                <td>{{ $item->issued_qty }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3" class="text-end">Total</th><th>{{ $issue->items->sum('issued_qty') }}</th></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
