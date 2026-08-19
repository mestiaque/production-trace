@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('New Production Plan') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">New Production Plan</h5>
            <a href="{{ route('tracing.production-plans.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.production-plans.store') }}">
                @csrf
                @include('production-trace::admin.production-plans.partials.form')
                <button type="submit" class="btn btn-primary mt-3">Save Plan</button>
                <a href="{{ route('tracing.production-plans.index') }}" class="btn btn-light mt-3">Cancel</a>
            </form>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
