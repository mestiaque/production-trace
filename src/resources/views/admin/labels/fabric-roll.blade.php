<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { margin: 0; padding: 4mm; font-family: Helvetica, Arial, sans-serif; }
    .label { border: 1px solid #333; border-radius: 2mm; padding: 3mm; }
    .top { display: flex; }
    .top .info { flex: 1; font-size: 9pt; }
    .top .barcode { text-align: center; }
    .row { margin-bottom: 1mm; }
    .row strong { display: inline-block; width: 22mm; }
    .code { font-size: 10pt; font-weight: bold; text-align: center; margin-top: 1mm; }
    img { max-width: 55mm; }
</style>
</head>
<body>
    <div class="label">
        <div class="top">
            <div class="info">
                <div class="row"><strong>Roll No:</strong> {{ $roll->roll_no }}</div>
                <div class="row"><strong>Fabric:</strong> {{ $roll->receiptItem->fabric->fabric_code ?? '-' }}</div>
                <div class="row"><strong>Color:</strong> {{ $roll->planLine->color->name ?? '-' }}</div>
                <div class="row"><strong>Shade:</strong> {{ $roll->shade ?? '-' }}</div>
                <div class="row"><strong>Batch/Lot:</strong> {{ $roll->batch_lot ?? '-' }}</div>
                <div class="row"><strong>Qty:</strong> {{ $roll->qty }} {{ $roll->uom }}</div>
                <div class="row"><strong>PO:</strong> {{ $roll->planLine->po_number ?? '-' }}</div>
            </div>
            <div class="barcode">
                <img src="data:image/png;base64,{{ $barcodePng }}" alt="barcode">
                <div class="code">{{ $roll->code }}</div>
            </div>
        </div>
    </div>
</body>
</html>
