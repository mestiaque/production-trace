@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('WIP Report') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Work-in-Progress by Stage</h5></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Stage</th><th>Pieces</th></tr></thead>
                <tbody>
                    @forelse($byStage as $stage => $qty)
                        <tr><td>{{ ucfirst(str_replace('_', ' ', $stage)) }}</td><td>{{ $qty }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-muted py-3">No active pieces in the system.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="fw-bold">
                    <tr><td>Total</td><td>{{ $byStage->sum() }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
