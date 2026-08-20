@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Production Plans') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Production Plans</h5>
            <div>
                {{-- @can('trc_production_plan_import.add')
                    <a href="{{ route('tracing.production-plans.import.create') }}" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-file-import"></i> Import</a>
                @endcan --}}
                @can('trc_production_plan.add')
                    <a href="{{ route('tracing.production-plans.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Plan</a>
                @endcan
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search Plan No" value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control trc-select2">
                        <option value="">All Status</option>
                        @foreach(['draft' => 'Draft', 'confirmed' => 'Confirmed', 'in_production' => 'In Production', 'closed' => 'Closed', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.production-plans.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Plan No</th><th>Buyer</th><th>Product</th><th>Season</th><th>Up Date</th><th>Styles</th><th>Total Qty</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $plan)
                            <tr>
                                <td>{{ $loop->iteration + $plans->firstItem() - 1 }}</td>
                                <td>{{ $plan->plan_no }}</td>
                                <td>{{ $plan->buyer->name ?? '-' }}</td>
                                <td>{{ $plan->product->name ?? '-' }}</td>
                                <td>{{ $plan->season->name ?? '-' }}</td>
                                <td>{{ optional($plan->up_date)->format('d M Y') }}</td>
                                <td>{{ $plan->styles_count }}</td>
                                <td>{{ $plan->totalOrderQty() }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ ['draft' => 'secondary', 'confirmed' => 'success', 'in_production' => 'primary', 'closed' => 'dark', 'cancelled' => 'danger'][$plan->status] ?? 'secondary' }}">
                                        {{ ucfirst(str_replace('_', ' ', $plan->status)) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_production_plan.view')
                                        <a href="{{ route('tracing.production-plans.show', $plan) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                    @endcan
                                    @can('trc_production_plan.edit')
                                        @if($plan->status === 'draft')
                                            <a href="{{ route('tracing.production-plans.edit', $plan) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                        @endif
                                    @endcan
                                    @can('trc_production_plan.delete')
                                        @if($plan->status === 'draft')
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deletePlanModal" data-action="{{ route('tracing.production-plans.destroy', $plan) }}">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted">No production plans found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $plans->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deletePlanModal', 'label' => 'production plan'])
@include('production-trace::admin.partials.select2-init')
@endsection
