@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabric Rolls') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Fabric Rolls</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search roll no / code" value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="qc_status" class="form-control trc-select2">
                        <option value="">All QC Status</option>
                        @foreach(['pending' => 'Pending', 'pass' => 'Pass', 'hold' => 'Hold', 'reject' => 'Reject'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('qc_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.fabric-rolls.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Roll No</th><th>Code</th><th>Fabric</th><th>Style/PO/Color</th><th>Balance</th><th>QC Status</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($rolls as $roll)
                            <tr>
                                <td>{{ $loop->iteration + $rolls->firstItem() - 1 }}</td>
                                <td>{{ $roll->roll_no }}</td>
                                <td>{{ $roll->code }}</td>
                                <td>{{ $roll->receiptItem->fabric->fabric_code ?? '-' }}</td>
                                <td>{{ $roll->planLine->planStyle->style_name ?? '' }} / {{ $roll->planLine->po_number ?? '' }} / {{ $roll->planLine->color->name ?? '' }}</td>
                                <td>{{ $roll->balance_qty }} {{ $roll->uom }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ ['pending' => 'secondary', 'pass' => 'success', 'hold' => 'warning', 'reject' => 'danger'][$roll->qc_status] ?? 'secondary' }}">
                                        {{ ucfirst($roll->qc_status) }}
                                    </span>
                                </td>
                                <td>{{ ucfirst(str_replace('_', ' ', $roll->status)) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('tracing.fabric-rolls.label', $roll) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Label"><i class="fa-solid fa-tag"></i></a>
                                    @can('trc_fabric_inspection.add')
                                        @if($roll->qc_status === 'pending')
                                            <a href="{{ route('tracing.fabric-inspections.create', ['roll_id' => $roll->id]) }}" class="btn btn-sm btn-outline-primary" title="Inspect"><i class="fa-solid fa-magnifying-glass"></i></a>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">No fabric rolls found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $rolls->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
