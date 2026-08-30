@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Capacity Planning') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Capacity Planning (IE)</h5>
            @can('trc_capacity_plan.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createCapacityPlanModal">
                    <i class="fa-solid fa-plus"></i> Add Plan
                </button>
            @endcan
        </div>
        <div class="card-body">
            <p class="text-muted mb-3">
                <code>Capacity = Available Minutes × Efficiency ÷ SMV</code> — capacity and any manpower shortage below
                are calculated automatically whenever a plan is saved; they are never entered by hand.
                <strong>Target Eff %</strong> is the planning assumption entered when the plan was saved;
                <strong>Actual Eff %</strong> is computed live from real sewing output scanned for that line and date
                (<code>output × SMV ÷ (operators × minutes) × 100</code>), so you can see whether the line is actually
                keeping up with the plan.
            </p>
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <select name="line_id" class="form-control trc-select2">
                        <option value="">All Lines</option>
                        @foreach($linesOptions as $l)
                            <option value="{{ $l->id }}" @selected(request('line_id') == $l->id)>{{ $l->code }} — {{ $l->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" name="date" class="form-control" value="{{ request('date') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.capacity_plans.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr>
                            <th>#</th><th>Date</th><th>Line</th><th>PO</th><th>SMV</th><th>Target Eff %</th><th>Actual Eff %</th>
                            <th>Operators (Avail / Req)</th><th>Shortage</th><th>Capacity (pcs)</th><th>Target</th><th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($capacityPlans as $cp)
                            @php($actualEff = $cp->actualEfficiencyPercent())
                            <tr class="{{ $cp->hasShortage() ? 'table-danger' : '' }}">
                                <td>{{ $loop->iteration + $capacityPlans->firstItem() - 1 }}</td>
                                <td>{{ $cp->plan_date->format('Y-m-d') }}</td>
                                <td>{{ $cp->line->code ?? '-' }} — {{ $cp->line->name ?? '-' }}</td>
                                <td>{{ $cp->planLine->po_number ?? '-' }}</td>
                                <td>{{ $cp->smv }}</td>
                                <td>{{ $cp->efficiency_percent }}%</td>
                                <td>
                                    @if($cp->actualOutputQty() > 0)
                                        <span class="badge p-1 px-2 text-white bg-{{ $actualEff >= $cp->efficiency_percent ? 'success' : ($actualEff >= $cp->efficiency_percent * 0.8 ? 'warning' : 'danger') }}">{{ $actualEff }}%</span>
                                    @else
                                        <span class="text-muted" title="No sewing output scanned yet for this line/date">-</span>
                                    @endif
                                </td>
                                <td>{{ $cp->operators_available }} / {{ $cp->operators_required }}</td>
                                <td>
                                    @if($cp->hasShortage())
                                        <span class="badge p-1 px-2 text-white bg-danger">-{{ $cp->shortage_operators }}</span>
                                    @else
                                        <span class="badge p-1 px-2 text-white bg-success">OK</span>
                                    @endif
                                </td>
                                <td>{{ number_format($cp->capacity_pieces) }}</td>
                                <td>{{ $cp->target_pieces ? number_format($cp->target_pieces) : '-' }}</td>
                                <td class="text-end">
                                    @can('trc_capacity_plan.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editCapacityPlanModal{{ $cp->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_capacity_plan.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteCapacityPlanModal" data-action="{{ route('tracing.capacity_plans.destroy', $cp) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_capacity_plan.edit')
                                <div class="modal fade" id="editCapacityPlanModal{{ $cp->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.capacity_plans.update', $cp) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Capacity Plan</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.capacity-plans.partials.fields', ['capacityPlan' => $cp])
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Update</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endcan
                        @empty
                            <tr><td colspan="12" class="text-center text-muted">No capacity plans found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $capacityPlans->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_capacity_plan.add')
    <div class="modal fade" id="createCapacityPlanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.capacity_plans.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Capacity Plan</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($capacityPlan = null)
                        @include('production-trace::admin.capacity-plans.partials.fields')
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteCapacityPlanModal', 'label' => 'capacity plan'])
@include('production-trace::admin.partials.select2-init')

@push('js')
<script>
    // Auto-fill SMV from the selected PO's style whenever it has one set —
    // delegated so it works for the create modal and every row's edit
    // modal without needing unique per-row element IDs.
    $(document).on('change', '.trc-capacity-plan-line', function () {
        var smv = $(this).find('option:selected').data('smv');
        if (smv) {
            $(this).closest('form').find('.trc-capacity-plan-smv').val(smv);
        }
    });
</script>
@endpush
@endsection
