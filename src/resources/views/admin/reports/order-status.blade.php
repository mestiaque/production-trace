@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Order/PO Status') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Order / PO Status</h5></div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <select name="plan_line_id" class="form-control" onchange="this.form.submit()">
                        <option value="">— All Plan Lines —</option>
                        @foreach($planLinesOptions as $opt)
                            <option value="{{ $opt->id }}" @selected(request('plan_line_id') == $opt->id)>{{ $opt->planStyle->style_name ?? '' }} / {{ $opt->po_number }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            @foreach($planLines as $line)
                <div class="mb-4">
                    <h6>{{ $line->planStyle->style_name ?? '' }} / {{ $line->po_number }} / {{ $line->color->name ?? '' }}
                        <span class="badge bg-secondary">{{ ucfirst($line->status) }}</span>
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead>
                                <tr><th>Size</th><th>Order Qty</th><th>Cut</th><th>Sewn</th><th>Finished</th><th>Passed</th><th>Approved</th><th>Packed</th><th>Shipped</th><th>Reject</th><th>Balance</th></tr>
                            </thead>
                            <tbody>
                                @foreach($line->sizes as $s)
                                    <tr>
                                        <td>{{ $s->size->name ?? '-' }}</td>
                                        <td>{{ $s->order_qty }}</td>
                                        <td>{{ $s->cut_qty }}</td>
                                        <td>{{ $s->sewn_qty }}</td>
                                        <td>{{ $s->finished_qty }}</td>
                                        <td>{{ $s->passed_qty }}</td>
                                        <td>{{ $s->approved_qty }}</td>
                                        <td>{{ $s->packed_qty }}</td>
                                        <td>{{ $s->shipped_qty }}</td>
                                        <td>{{ $s->reject_qty }}</td>
                                        <td>{{ max(0, $s->order_qty - $s->shipped_qty) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fw-bold">
                                <tr>
                                    <td>Total</td>
                                    <td>{{ $line->sizes->sum('order_qty') }}</td>
                                    <td>{{ $line->sizes->sum('cut_qty') }}</td>
                                    <td>{{ $line->sizes->sum('sewn_qty') }}</td>
                                    <td>{{ $line->sizes->sum('finished_qty') }}</td>
                                    <td>{{ $line->sizes->sum('passed_qty') }}</td>
                                    <td>{{ $line->sizes->sum('approved_qty') }}</td>
                                    <td>{{ $line->sizes->sum('packed_qty') }}</td>
                                    <td>{{ $line->sizes->sum('shipped_qty') }}</td>
                                    <td>{{ $line->sizes->sum('reject_qty') }}</td>
                                    <td>{{ max(0, $line->sizes->sum('order_qty') - $line->sizes->sum('shipped_qty')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endforeach
            {{ $planLines->links() }}
        </div>
    </div>
</div>
@endsection
