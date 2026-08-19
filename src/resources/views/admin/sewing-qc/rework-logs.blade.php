@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Rework Logs') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Rework Logs</h5>
            <form method="GET" class="d-flex gap-2">
                <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                    @foreach(['pending', 'returned', 'rejected'] as $status)
                        <option value="{{ $status }}" @selected(request('status', 'pending') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Piece Code</th><th>Style/PO</th><th>Stage</th><th>Defect</th><th>Sent At</th><th>Returned At</th><th>Status</th><th>By</th></tr></thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->garmentUnit->code ?? '-' }}</td>
                            <td>{{ $log->garmentUnit->planLineSize->planLine->planStyle->style_name ?? '' }} / {{ $log->garmentUnit->planLineSize->planLine->po_number ?? '' }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $log->stage)) }}</td>
                            <td>{{ $log->defectType->name ?? '-' }}</td>
                            <td>{{ $log->sent_at?->format('d M Y H:i') }}</td>
                            <td>{{ $log->returned_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td><span class="badge bg-{{ ['pending' => 'warning', 'returned' => 'success', 'rejected' => 'danger'][$log->status] ?? 'secondary' }}">{{ ucfirst($log->status) }}</span></td>
                            <td>{{ $log->byUser->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">No rework logs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
