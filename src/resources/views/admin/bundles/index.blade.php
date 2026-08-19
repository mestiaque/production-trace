@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Bundles') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Bundles</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search bundle no" value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control trc-select2">
                        <option value="">All Status</option>
                        @foreach(['open' => 'Open', 'qc_pending' => 'QC Pending', 'incomplete' => 'Incomplete', 'complete' => 'Complete', 'issued_embroidery' => 'Issued (Embroidery)', 'issued_print' => 'Issued (Print)', 'issued_sewing' => 'Issued (Sewing)', 'consumed' => 'Consumed'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.bundles.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Bundle No</th><th>Cutting</th><th>Part</th><th>Size</th><th>Color</th><th>Qty</th><th>QC Status</th><th>Status</th><th>Flags</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($bundles as $bundle)
                            <tr>
                                <td>{{ $loop->iteration + $bundles->firstItem() - 1 }}</td>
                                <td>{{ $bundle->bundle_no }}</td>
                                <td>{{ $bundle->cutting->cut_no ?? '-' }}</td>
                                <td>{{ $bundle->part->name ?? '-' }}</td>
                                <td>{{ $bundle->size->name ?? '-' }}</td>
                                <td>{{ $bundle->color->name ?? '-' }}</td>
                                <td>{{ $bundle->bundle_qty }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ ['pending' => 'secondary', 'passed' => 'success', 'partial' => 'warning', 'failed' => 'danger'][$bundle->qc_status] ?? 'secondary' }}">
                                        {{ ucfirst($bundle->qc_status) }}
                                    </span>
                                </td>
                                <td>{{ ucfirst(str_replace('_', ' ', $bundle->status)) }}</td>
                                <td>
                                    @if($bundle->requires_embroidery)<span class="badge bg-info text-dark">EMB</span>@endif
                                    @if($bundle->requires_print)<span class="badge bg-info text-dark">PRINT</span>@endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('tracing.bundles.label', $bundle) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Label"><i class="fa-solid fa-tag"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted">No bundles found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $bundles->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
