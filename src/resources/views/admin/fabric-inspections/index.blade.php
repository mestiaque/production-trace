@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabric Inspections') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Fabric Inspections (4-Point QC)</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-2">
                    <select name="result" class="form-control trc-select2">
                        <option value="">All Results</option>
                        @foreach(['pass' => 'Pass', 'hold' => 'Hold', 'reject' => 'Reject'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('result') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.fabric-inspections.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Roll</th><th>Date</th><th>Inspected Qty</th><th>Points/100sqyd</th><th>Result</th><th>Inspector</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($inspections as $inspection)
                            <tr>
                                <td>{{ $loop->iteration + $inspections->firstItem() - 1 }}</td>
                                <td>{{ $inspection->roll->roll_no ?? '-' }} ({{ $inspection->roll->code ?? '' }})</td>
                                <td>{{ optional($inspection->inspection_date)->format('d M Y') }}</td>
                                <td>{{ $inspection->inspected_qty }}</td>
                                <td>{{ $inspection->points_per_100sqyd }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ ['pass' => 'success', 'hold' => 'warning', 'reject' => 'danger'][$inspection->result] ?? 'secondary' }}">
                                        {{ ucfirst($inspection->result) }}
                                    </span>
                                </td>
                                <td>{{ $inspection->inspector->name ?? '-' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('tracing.fabric-inspections.show', $inspection) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">No inspections found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $inspections->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
