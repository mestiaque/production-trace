@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Edit Production Plan ' . $plan->plan_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Edit Plan — {{ $plan->plan_no }}</h5>
            <a href="{{ route('tracing.production-plans.show', $plan) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.production-plans.update', $plan) }}">
                @csrf @method('PUT')
                @include('production-trace::admin.production-plans.partials.form')
                <button type="submit" class="btn btn-primary mt-3">Update Plan</button>
                <a href="{{ route('tracing.production-plans.show', $plan) }}" class="btn btn-light mt-3">Cancel</a>
            </form>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
