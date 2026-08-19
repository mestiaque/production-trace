@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Sewing Target vs Output Board') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Target vs Output Board — {{ $date }}</h5>
            <form method="GET" class="d-flex gap-2">
                <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}" onchange="this.form.submit()">
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0 text-center align-middle">
                <thead>
                    <tr>
                        <th>Line</th>
                        @for($h = 1; $h <= 12; $h++)
                            <th>Hr {{ $h }}</th>
                        @endfor
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lines as $line)
                        @php $lineTargets = $targets->get($line->id, collect())->keyBy('hour_slot'); @endphp
                        <tr>
                            <td class="text-start"><strong>{{ $line->name }}</strong></td>
                            @for($h = 1; $h <= 12; $h++)
                                @php $t = $lineTargets->get($h); @endphp
                                <td>
                                    <div>{{ $t->achieved_qty ?? 0 }} / {{ $t->target_qty ?? 0 }}</div>
                                    @if($t && $t->target_qty > 0)
                                        <small class="text-muted">{{ $t->efficiencyPercent() }}%</small>
                                    @endif
                                    @can('trc_sewing_board.edit')
                                        <form method="POST" action="{{ route('tracing.sewing-board.set-target') }}" class="mt-1">
                                            @csrf
                                            <input type="hidden" name="line_id" value="{{ $line->id }}">
                                            <input type="hidden" name="date" value="{{ $date }}">
                                            <input type="hidden" name="hour_slot" value="{{ $h }}">
                                            <input type="number" name="target_qty" min="0" class="form-control form-control-sm" style="width:60px;display:inline-block" value="{{ $t->target_qty ?? 0 }}" onchange="this.form.submit()">
                                        </form>
                                    @endcan
                                </td>
                            @endfor
                            <td><strong>{{ $lineTargets->sum('achieved_qty') }} / {{ $lineTargets->sum('target_qty') }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="14" class="text-center text-muted py-3">No active lines.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
