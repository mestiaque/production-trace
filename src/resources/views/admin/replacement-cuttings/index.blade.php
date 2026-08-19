@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Replacement Cutting') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Replacement Cutting Requests</h5>
            <form method="GET" class="d-flex gap-2">
                <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="">— All Status —</option>
                    @foreach(['requested', 'cut', 'closed'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead>
                    <tr>
                        <th>Ref No</th><th>Bundle</th><th>Part / Size</th><th>Requested</th><th>Cut</th><th>Received</th>
                        <th>Status</th><th>Requested By</th><th>Cut By</th>
                        @can('trc_replacement_cutting.edit')
                            <th style="width:220px">Action</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        <tr>
                            <td>{{ $req->ref_no }}</td>
                            <td>{{ $req->bundle->bundle_no ?? '-' }}</td>
                            <td>{{ $req->bundle->part->name ?? '-' }} / {{ $req->bundle->size->name ?? '-' }}</td>
                            <td>{{ $req->requested_qty }}</td>
                            <td>{{ $req->cut_qty }}</td>
                            <td>{{ $req->received_qty }}</td>
                            <td><span class="badge bg-{{ $req->status === 'closed' ? 'success' : ($req->status === 'cut' ? 'info' : 'warning') }}">{{ ucfirst($req->status) }}</span></td>
                            <td>{{ $req->requestedBy->name ?? '-' }}</td>
                            <td>{{ $req->cutBy->name ?? '-' }}</td>
                            @can('trc_replacement_cutting.edit')
                                <td>
                                    @if($req->status !== 'closed')
                                        <form method="POST" action="{{ route('tracing.replacement-cuttings.record-cut', $req) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="number" name="cut_qty" min="1" class="form-control form-control-sm" placeholder="Cut qty" required>
                                            <button type="submit" class="btn btn-sm btn-primary">Record</button>
                                        </form>
                                    @endif
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-3">No replacement cutting requests.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $requests->links() }}</div>
    </div>
</div>
@endsection
