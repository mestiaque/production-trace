@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Finishing — Input Scan') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Finishing — Input Scan</h5></div>
        <div class="card-body text-center py-5">
            <form method="POST" action="{{ route('tracing.finishing.scan-in') }}">
                @csrf
                <label class="form-label d-block mb-3" style="font-size:1.1rem">Scan a garment piece to start finishing</label>
                <input type="text" name="code" class="form-control form-control-lg text-center mx-auto" style="max-width:420px; font-size:1.5rem; letter-spacing:1px;" autofocus autocomplete="off" required>
                <button type="submit" class="btn btn-primary btn-lg mt-3"><i class="fa-solid fa-magnifying-glass"></i> Start</button>
            </form>
        </div>
    </div>
</div>
@endsection
