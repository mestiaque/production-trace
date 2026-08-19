@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Cutting ' . $cutting->cut_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Cutting — {{ $cutting->cut_no }}</h5>
            <div>
                @if($cutting->bundles->isNotEmpty())
                    <a href="{{ route('tracing.cuttings.bundle-labels', $cutting) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-tags"></i> Print Bundle Labels</a>
                @endif
                <a href="{{ route('tracing.cuttings.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4"><strong>Plan Line:</strong> {{ $cutting->planLine->planStyle->style_name ?? '' }} / {{ $cutting->planLine->po_number ?? '' }} / {{ $cutting->planLine->color->name ?? '' }}</div>
                <div class="col-md-2"><strong>Cut Date:</strong> {{ optional($cutting->cut_date)->format('d M Y') }}</div>
                <div class="col-md-2"><strong>Table/Lay:</strong> {{ $cutting->table_no }} / {{ $cutting->lay_no }}</div>
                <div class="col-md-2"><strong>Fabric Issue:</strong> {{ $cutting->fabricIssue->issue_no ?? '-' }}</div>
                <div class="col-md-2">
                    <strong>Status:</strong>
                    <span class="badge p-1 text-white bg-{{ ['open' => 'secondary', 'completed' => 'success', 'closed' => 'dark'][$cutting->status] ?? 'secondary' }}">
                        {{ ucfirst($cutting->status) }}
                    </span>
                </div>
            </div>

            <h6>Cutting Items</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm align-middle">
                    <thead><tr><th>Part</th><th>Size</th><th>Required</th><th>Cut Qty</th><th>Extra</th><th>Rejected</th></tr></thead>
                    <tbody>
                        @forelse($cutting->items as $item)
                            <tr class="{{ $item->over_tolerance ? 'table-warning' : '' }}">
                                <td>{{ $item->part->name ?? '-' }}</td>
                                <td>{{ $item->size->name ?? '-' }}</td>
                                <td>{{ $item->required_qty }}</td>
                                <td>{{ $item->cut_qty }}</td>
                                <td>{{ $item->extra_qty }}</td>
                                <td>{{ $item->rejected_qty }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">No items.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @can('trc_cutting.edit')
                @if($cutting->bundles->isEmpty())
                    <form method="POST" action="{{ route('tracing.cuttings.generate-bundles', $cutting) }}" class="row g-2 mb-4 align-items-end">
                        @csrf
                        <div class="col-md-3">
                            <label class="form-label">Bundle Size</label>
                            <input type="number" min="1" name="bundle_size" class="form-control" value="{{ $defaultBundleQty }}" required>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-layer-group"></i> Generate Bundles</button>
                        </div>
                    </form>
                @endif
            @endcan

            <h6>Bundles</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead><tr><th>Bundle No</th><th>Part</th><th>Size</th><th>Qty</th><th>QC Status</th><th>Stage</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse($cutting->bundles as $bundle)
                            <tr>
                                <td>{{ $bundle->bundle_no }}</td>
                                <td>{{ $bundle->part->name ?? '-' }}</td>
                                <td>{{ $bundle->size->name ?? '-' }}</td>
                                <td>{{ $bundle->bundle_qty }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ ['pending' => 'secondary', 'passed' => 'success', 'partial' => 'warning', 'failed' => 'danger'][$bundle->qc_status] ?? 'secondary' }}">
                                        {{ ucfirst($bundle->qc_status) }}
                                    </span>
                                </td>
                                <td>{{ ucfirst(str_replace('_', ' ', $bundle->current_stage)) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('tracing.bundles.label', $bundle) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Label"><i class="fa-solid fa-tag"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No bundles generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
