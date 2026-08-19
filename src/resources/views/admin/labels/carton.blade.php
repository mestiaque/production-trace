<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { margin: 0; padding: 3mm; font-family: Helvetica, Arial, sans-serif; font-size: 9pt; }
    .label { border: 0.4mm solid #333; padding: 3mm; text-align: center; }
    .code { font-weight: bold; font-size: 10pt; margin-top: 1.5mm; }
    .meta { font-size: 8pt; margin-top: 1mm; }
    .qty { font-weight: bold; font-size: 11pt; margin-top: 1.5mm; }
    img { max-width: 60mm; }
    table { width: 100%; margin-top: 2mm; font-size: 7.5pt; border-collapse: collapse; }
    table td, table th { border: 0.2mm solid #999; padding: 0.5mm 1mm; }
</style>
</head>
<body>
    <div class="label">
        <img src="data:image/png;base64,{{ $barcodePng }}" alt="barcode">
        <div class="code">{{ $carton->code }} — Carton #{{ $carton->carton_no }}</div>
        <div class="meta">{{ $carton->packingList->planLine->planStyle->style_name ?? '' }} / {{ $carton->packingList->planLine->po_number ?? '' }} / {{ $carton->packingList->planLine->color->name ?? '' }}</div>
        <div class="meta">Buyer: {{ $carton->packingList->buyer->name ?? '-' }} — PL: {{ $carton->packingList->pl_no }}</div>
        <div class="qty">Qty: {{ $carton->total_qty }}</div>
        <table>
            <thead><tr><th>Size</th><th>Qty</th></tr></thead>
            <tbody>
                @foreach($carton->items as $item)
                    <tr><td>{{ $item->size->name ?? '-' }}</td><td>{{ $item->qty }}</td></tr>
                @endforeach
            </tbody>
        </table>
        @if($carton->gross_weight || $carton->cbm)
            <div class="meta">GW: {{ $carton->gross_weight ?? '-' }} kg — NW: {{ $carton->net_weight ?? '-' }} kg — CBM: {{ $carton->cbm ?? '-' }}</div>
        @endif
    </div>
</body>
</html>
