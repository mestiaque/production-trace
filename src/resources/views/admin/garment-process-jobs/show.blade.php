@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Job — ' . $job->job_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $job->job_no }} — {{ $job->process_type === 'print' ? 'Garment Print' : 'Wash' }}</h5>
            <a href="{{ route('tracing.garment-process-jobs.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-2"><strong>Vendor:</strong> {{ $job->is_inhouse ? 'In-house' : ($job->vendor->name ?? '-') }}</div>
                <div class="col-md-3 mb-2"><strong>Style/PO/Color:</strong> {{ $job->planLine->planStyle->style_name ?? '' }} / {{ $job->planLine->po_number ?? '' }} / {{ $job->planLine->color->name ?? '' }}</div>
                <div class="col-md-3 mb-2"><strong>Issue Date:</strong> {{ optional($job->issue_date)->format('d M Y') }}</div>
                <div class="col-md-3 mb-2"><strong>Status:</strong> <span class="badge p-1 text-white bg-{{ ['issued' => 'secondary', 'partial_received' => 'warning', 'received' => 'info', 'closed' => 'success'][$job->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $job->status)) }}</span></div>
            </div>

            @if($job->status !== 'closed')
                @can('trc_garment_process.add')
                    <hr>
                    <form method="POST" action="{{ route('tracing.garment-process-jobs.add-garment', $job) }}" class="d-flex gap-2 align-items-end" style="max-width:420px">
                        @csrf
                        <div class="flex-grow-1">
                            <label class="form-label">Scan Garment Piece to Issue</label>
                            <input type="text" name="code" class="form-control" autofocus autocomplete="off" required>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Issue</button>
                    </form>
                @endcan
            @endif

            @can('trc_garment_process.edit')
                @if($job->status !== 'closed' && $job->items->isNotEmpty())
                    <form method="POST" action="{{ route('tracing.garment-process-jobs.close', $job) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Close this job? Every piece must be resolved first.')">
                            <i class="fa-solid fa-lock"></i> Close Job
                        </button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Pieces in this Job</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Piece Code</th><th>Size</th><th>Status</th><th>Last QC Result</th>
                        @canany(['trc_garment_process.receive', 'trc_garment_process.qc'])
                            <th style="min-width:520px">Actions</th>
                        @endcanany
                    </tr>
                </thead>
                <tbody>
                    @forelse($job->items as $item)
                        <tr>
                            <td>{{ $item->garmentUnit->code ?? '-' }}</td>
                            <td>{{ $item->garmentUnit->planLineSize->size->name ?? '-' }}</td>
                            <td><span class="badge bg-{{ ['issued' => 'secondary', 'received' => 'info', 'loss' => 'warning', 'reject' => 'danger'][$item->status] ?? 'secondary' }}">{{ ucfirst($item->status) }}</span></td>
                            <td>{{ ucfirst($item->qcInspections->last()->result ?? '-') }}</td>
                            @canany(['trc_garment_process.receive', 'trc_garment_process.qc'])
                                <td>
                                    @can('trc_garment_process.receive')
                                        @if($item->status === 'issued')
                                            <form method="POST" action="{{ route('tracing.garment-process-job-items.receive', $item) }}" class="d-flex gap-1 mb-1">
                                                @csrf
                                                <select name="outcome" class="form-control form-control-sm" style="width:120px">
                                                    <option value="received">Received</option>
                                                    <option value="loss">Loss</option>
                                                    <option value="reject">Reject</option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-outline-primary">Mark</button>
                                            </form>
                                        @endif
                                    @endcan
                                    @can('trc_garment_process.qc')
                                        @if($item->status === 'received')
                                            <form method="POST" action="{{ route('tracing.garment-process-jobs.qc') }}" class="d-flex gap-1 flex-wrap">
                                                @csrf
                                                <input type="hidden" name="job_item_id" value="{{ $item->id }}">
                                                <select name="result" class="form-control form-control-sm" style="width:110px">
                                                    <option value="pass">Pass</option>
                                                    <option value="hold">Hold</option>
                                                    <option value="rewash">Rewash</option>
                                                    <option value="reject">Reject</option>
                                                </select>
                                                @if($job->process_type === 'wash')
                                                    <select name="shade_result" class="form-control form-control-sm" style="width:90px">
                                                        <option value="">Shade</option>
                                                        <option value="pass">Pass</option>
                                                        <option value="fail">Fail</option>
                                                    </select>
                                                    <select name="shrinkage_result" class="form-control form-control-sm" style="width:100px">
                                                        <option value="">Shrink.</option>
                                                        <option value="pass">Pass</option>
                                                        <option value="fail">Fail</option>
                                                    </select>
                                                @endif
                                                <select name="defects[0][defect_type_id]" class="form-control form-control-sm" style="width:140px">
                                                    <option value="">— defect —</option>
                                                    @foreach($defectTypesOptions as $dt)
                                                        <option value="{{ $dt->id }}">{{ $dt->name }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="number" name="defects[0][qty]" min="1" class="form-control form-control-sm" placeholder="Qty" style="width:70px" value="1">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">QC</button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            @endcanany
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No pieces issued yet — scan one above.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
