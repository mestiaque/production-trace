@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Bundle QC — Scan') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Bundle QC — Scan</h5>
            <a href="{{ route('tracing.bundles.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-box-archive"></i> All Bundles</a>
        </div>
        <div class="card-body text-center py-5">
            <form method="POST" action="{{ route('tracing.bundle-qc.resolve') }}">
                @csrf
                <label class="form-label d-block mb-3" style="font-size:1.1rem">Scan a bundle code</label>
                <input type="text" name="code" class="form-control form-control-lg text-center mx-auto" style="max-width:420px; font-size:1.5rem; letter-spacing:1px;" autofocus autocomplete="off" required>
                <button type="submit" class="btn btn-primary btn-lg mt-3"><i class="fa-solid fa-magnifying-glass"></i> Resolve</button>
            </form>
        </div>
    </div>
</div>
@endsection
