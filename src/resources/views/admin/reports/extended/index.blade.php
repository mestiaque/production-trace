@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Extended Reports') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Extended Reports</h5></div>
        <div class="list-group list-group-flush">
            @foreach($reports as $key => $label)
                <a href="{{ route('tracing.reports.extended.show', $key) }}" class="list-group-item list-group-item-action">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</div>
@endsection
