@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Import Preview') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Import Preview</h5>
            <a href="{{ route('tracing.production-plans.import.create') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Upload a different file</a>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4"><strong>Buyer:</strong> {{ $buyerName }}</div>
                <div class="col-md-4"><strong>Product:</strong> {{ $productName }}</div>
                <div class="col-md-4"><strong>Styles parsed:</strong> {{ count($parsed['styles']) }}</div>
            </div>

            @if(!empty($parsed['errors']))
                <div class="alert alert-warning">
                    <strong>{{ count($parsed['errors']) }} row(s) skipped:</strong>
                    <ul class="mb-0">
                        @foreach($parsed['errors'] as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @forelse($parsed['styles'] as $style)
                <div class="card mb-3">
                    <div class="card-header">
                        <strong>{{ $style['style_name'] }}</strong> @if($style['style_no']) — {{ $style['style_no'] }} @endif
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0">
                                <thead>
                                    <tr><th>PO Number</th><th>Fabric</th><th>Sample RCV</th><th>Trim Card</th><th>Size Qty</th><th>Total</th><th>Shipment</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($style['lines'] as $line)
                                        <tr>
                                            <td>{{ $line['po_number'] }}</td>
                                            <td>{{ $line['fabric_code'] }}</td>
                                            <td>{{ ucfirst($line['sample_rcv_status']) }}</td>
                                            <td>{{ ucfirst($line['trim_card_rcv_status']) }}</td>
                                            <td>{{ collect($line['sizes'])->map(fn ($qty, $sizeId) => $qty)->implode(', ') }} pcs across {{ count($line['sizes']) }} size(s)</td>
                                            <td class="fw-bold">{{ array_sum($line['sizes']) }}</td>
                                            <td>{{ $line['shipment_date'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @empty
                <div class="alert alert-danger">Nothing parsed successfully — nothing to import.</div>
            @endforelse

            @if(!empty($parsed['styles']))
                <form method="POST" action="{{ route('tracing.production-plans.import.commit') }}">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="fa-solid fa-check"></i> Commit Import ({{ collect($parsed['styles'])->sum(fn ($s) => array_sum(array_map(fn ($l) => array_sum($l['sizes']), $s['lines']))) }} pcs)
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
