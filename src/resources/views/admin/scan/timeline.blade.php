@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Traceability — ' . $garment->code) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3 d-print-none">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Full Traceability — {{ $garment->code }}</h5>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="fa-solid fa-print"></i> Print / Save PDF</button>
                <a href="{{ route('tracing.scan.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0">Piece Header</h6></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-2 mb-2"><strong>Plan:</strong> {{ $plan_line->planStyle->plan->plan_no ?? '-' }}</div>
                <div class="col-md-2 mb-2"><strong>Style:</strong> {{ $plan_line->planStyle->style_name ?? '-' }}</div>
                <div class="col-md-2 mb-2"><strong>PO:</strong> {{ $plan_line->po_number }}</div>
                <div class="col-md-2 mb-2"><strong>Color:</strong> {{ $plan_line->color->name ?? '-' }}</div>
                <div class="col-md-2 mb-2"><strong>Size:</strong> {{ $garment->planLineSize->size->name ?? '-' }}</div>
                <div class="col-md-2 mb-2"><strong>Status:</strong> {{ ucfirst($garment->status) }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Timeline</h6></div>
        <div class="card-body">
            <div class="trc-timeline">
                @forelse($timeline as $entry)
                    <div class="trc-timeline-item {{ $entry['precise'] ? 'trc-timeline-precise' : 'trc-timeline-context' }}">
                        <div class="trc-timeline-dot"></div>
                        <div class="trc-timeline-content">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $entry['stage'] }}</strong>
                                <span class="text-muted small">{{ $entry['at'] ? \Carbon\Carbon::parse($entry['at'])->format('d M Y H:i') : '-' }}</span>
                            </div>
                            <div class="small">{{ $entry['detail'] }}</div>
                            @unless($entry['precise'])
                                <span class="badge bg-secondary">plan-line context, not proven per-piece</span>
                            @endunless
                        </div>
                    </div>
                @empty
                    <div class="text-muted">No traceability events recorded yet for this piece.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<style>
    .trc-timeline { position: relative; padding-left: 24px; }
    .trc-timeline-item { position: relative; padding-bottom: 16px; border-left: 2px solid #dee2e6; padding-left: 16px; margin-left: 4px; }
    .trc-timeline-item:last-child { border-left-color: transparent; }
    .trc-timeline-dot { position: absolute; left: -7px; top: 2px; width: 12px; height: 12px; border-radius: 50%; background: #0d6efd; }
    .trc-timeline-context .trc-timeline-dot { background: #adb5bd; }
    @media print {
        .d-print-none { display: none !important; }
    }
</style>
@endsection
