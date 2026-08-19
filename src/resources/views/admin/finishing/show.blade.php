@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Finishing — ' . $record->garmentUnit->code) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Finishing — {{ $record->garmentUnit->code }}</h5>
            <a href="{{ route('tracing.finishing.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Scan Another</a>
        </div>
        <div class="card-body">
            @if($record->is_metal_blocked)
                <div class="alert alert-danger fw-bold">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    METAL DETECTED — this piece is BLOCKED and cannot proceed until cleared by an authorised user.
                    @can('trc_finishing.clear_metal')
                        <form method="POST" action="{{ route('tracing.finishing.records.clear-metal', $record) }}" class="mt-2">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Clear this metal-detection block?')">Clear Block</button>
                        </form>
                    @endcan
                </div>
            @endif

            @if($record->result === 'pending')
                <form method="POST" action="{{ route('tracing.finishing.records.checklist', $record) }}">
                    @csrf
                    <div class="row">
                        @foreach([
                            'thread_trimmed' => 'Thread Trimmed',
                            'measured' => 'Measured',
                            'pressed' => 'Pressed',
                            'metal_detection_done' => 'Metal Detection Done',
                            'poly_ready' => 'Poly Ready',
                        ] as $field => $label)
                            <div class="col-md-2 mb-3 form-check">
                                <input type="checkbox" name="{{ $field }}" value="1" class="form-check-input" id="cb_{{ $field }}" @checked($record->$field)>
                                <label class="form-check-label" for="cb_{{ $field }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Metal Detect Result</label>
                            <select name="metal_detect_result" class="form-control">
                                <option value="">— N/A —</option>
                                <option value="pass" @selected($record->metal_detect_result === 'pass')>Pass</option>
                                <option value="fail" @selected($record->metal_detect_result === 'fail')>Fail (blocks piece)</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-secondary">Save Checklist</button>
                </form>

                <hr>
                <h6>Output Scan</h6>
                <form method="POST" action="{{ route('tracing.finishing.records.output', $record) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label">Result</label>
                        <select name="result" class="form-control" required>
                            <option value="pass">Pass</option>
                            <option value="rework">Rework</option>
                            <option value="reject">Reject</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Defect Type</label>
                        <select name="defect_type_id" class="form-control">
                            <option value="">— None —</option>
                            @foreach($defectTypesOptions as $dt)
                                <option value="{{ $dt->id }}">{{ $dt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Remarks</label>
                        <input type="text" name="remarks" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Save</button>
                    </div>
                </form>
                @if(! $record->isChecklistComplete())
                    <div class="form-text text-warning mt-2">All checklist steps must be checked before output scan will be accepted.</div>
                @endif
            @else
                <div class="alert alert-{{ $record->result === 'pass' ? 'success' : 'warning' }} mb-0">
                    This attempt is closed — result: <strong>{{ ucfirst($record->result) }}</strong>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
