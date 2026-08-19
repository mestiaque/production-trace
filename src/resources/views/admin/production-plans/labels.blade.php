{{--
    Plain browser-print list of garment piece codes — P2-scoped placeholder
    for real Code128 label printing, which arrives with P3's barcode engine
    (see the Phase 2 plan doc's "Scope trims"). Reuses the same print-table
    layout as every other Production Trace print-out.
--}}
@extends('printMaster2')

@section('title', 'Piece Labels — ' . $plan->plan_no)

@section('contents')
    <div class="print-header">
        <div class="company-info">
            <div>
                <div class="company-name">{{ config('production-trace.company.name') }}</div>
            </div>
            <div class="text-right">
                <div class="report-title"><span>Piece Labels — {{ $plan->plan_no }}</span></div>
                <div class="print-time">Printed: {{ now()->format('d M Y, h:i A') }}</div>
            </div>
        </div>
    </div>

    <table style="margin-bottom:10px;">
        <tbody>
            <tr><td style="width:180px;"><strong>Buyer</strong></td><td>{{ $plan->buyer->name ?? '-' }}</td></tr>
            <tr><td><strong>Total Pieces</strong></td><td>{{ $units->count() }}</td></tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr><th>#</th><th>Code</th><th>Style</th><th>PO</th><th>Color</th><th>Size</th></tr>
        </thead>
        <tbody>
            @forelse($units as $i => $unit)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $unit->code }}</strong></td>
                    <td>{{ $unit->planLineSize->planLine->planStyle->style_name ?? '-' }}</td>
                    <td>{{ $unit->planLineSize->planLine->po_number ?? '-' }}</td>
                    <td>{{ $unit->planLineSize->planLine->color->name ?? '-' }}</td>
                    <td>{{ $unit->planLineSize->size->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">No pieces generated yet — confirm the plan first.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
