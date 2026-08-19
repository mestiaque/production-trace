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
            <h5 class="mb-0">{{ $job->job_no }} — {{ ucfirst($job->process_type) }}</h5>
            <a href="{{ route('tracing.part-process-jobs.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-2"><strong>Vendor:</strong> {{ $job->is_inhouse ? 'In-house' : ($job->vendor->name ?? '-') }}</div>
                <div class="col-md-3 mb-2"><strong>Style/PO/Color:</strong> {{ $job->planLine->planStyle->style_name ?? '' }} / {{ $job->planLine->po_number ?? '' }} / {{ $job->planLine->color->name ?? '' }}</div>
                <div class="col-md-3 mb-2"><strong>Issue Date:</strong> {{ optional($job->issue_date)->format('d M Y') }}</div>
                <div class="col-md-3 mb-2"><strong>Status:</strong> <span class="badge p-1 text-white bg-{{ ['issued' => 'secondary', 'partial_received' => 'warning', 'received' => 'info', 'closed' => 'success'][$job->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $job->status)) }}</span></div>
            </div>

            @if($job->status !== 'closed')
                @can('trc_part_process.add')
                    <hr>
                    <form method="POST" action="{{ route('tracing.part-process-jobs.add-bundle', $job) }}" class="d-flex gap-2 align-items-end" style="max-width:420px">
                        @csrf
                        <div class="flex-grow-1">
                            <label class="form-label">Scan Bundle to Issue</label>
                            <input type="text" name="code" class="form-control" autofocus autocomplete="off" required>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Issue</button>
                    </form>
                @endcan
            @endif

            @can('trc_part_process.edit')
                @if($job->status !== 'closed' && $job->items->isNotEmpty())
                    <form method="POST" action="{{ route('tracing.part-process-jobs.close', $job) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Close this job? All items must be fully reconciled.')">
                            <i class="fa-solid fa-lock"></i> Close Job
                        </button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Bundles in this Job</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Bundle</th><th>Part/Size</th><th>Issue Qty</th><th>Received</th><th>Loss</th><th>Reject</th><th>Balance</th><th>QC'd</th><th>Status</th>
                        @canany(['trc_part_process.receive', 'trc_part_process.qc'])
                            <th style="min-width:420px">Actions</th>
                        @endcanany
                    </tr>
                </thead>
                <tbody>
                    @forelse($job->items as $item)
                        <tr>
                            <td>{{ $item->bundle->bundle_no }}</td>
                            <td>{{ $item->bundle->part->name ?? '-' }} / {{ $item->bundle->size->name ?? '-' }}</td>
                            <td>{{ $item->issue_qty }}</td>
                            <td>{{ $item->receive_qty }}</td>
                            <td>{{ $item->loss_qty }}</td>
                            <td>{{ $item->reject_qty }}</td>
                            <td>{{ $item->receivedBalance() }}</td>
                            <td>{{ $item->qcInspections->sum('inspected_qty') }} / {{ $item->receive_qty }}</td>
                            <td><span class="badge bg-{{ $item->status === 'received' ? 'success' : 'secondary' }}">{{ ucfirst($item->status) }}</span></td>
                            @canany(['trc_part_process.receive', 'trc_part_process.qc'])
                                <td>
                                    @can('trc_part_process.receive')
                                        @if($item->receivedBalance() > 0)
                                            <form method="POST" action="{{ route('tracing.part-process-job-items.receive', $item) }}" class="d-flex gap-1 mb-1">
                                                @csrf
                                                <input type="number" name="receive_qty" min="0" class="form-control form-control-sm" placeholder="Recv" style="width:70px" value="0">
                                                <input type="number" name="loss_qty" min="0" class="form-control form-control-sm" placeholder="Loss" style="width:70px" value="0">
                                                <input type="number" name="reject_qty" min="0" class="form-control form-control-sm" placeholder="Rej" style="width:70px" value="0">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">Receive</button>
                                            </form>
                                        @endif
                                    @endcan
                                    @can('trc_part_process.qc')
                                        @if($item->qcBalance() > 0)
                                            <form method="POST" action="{{ route('tracing.part-process-jobs.qc') }}" class="d-flex gap-1 flex-wrap">
                                                @csrf
                                                <input type="hidden" name="job_item_id" value="{{ $item->id }}">
                                                <input type="number" name="pass_qty" min="0" class="form-control form-control-sm" placeholder="Pass" style="width:70px" value="0">
                                                <input type="number" name="reject_qty" min="0" class="form-control form-control-sm" placeholder="Rej" style="width:70px" value="0">
                                                <input type="number" name="rework_qty" min="0" class="form-control form-control-sm" placeholder="Rwk" style="width:70px" value="0">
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
                        <tr><td colspan="10" class="text-center text-muted py-3">No bundles issued yet — scan one above.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
