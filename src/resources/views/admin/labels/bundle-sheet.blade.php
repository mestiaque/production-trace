<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 5mm; }
    body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 7pt; }
    .label {
        display: inline-block;
        width: 50mm; height: 25mm;
        border: 0.3mm solid #999;
        box-sizing: border-box;
        padding: 2mm;
        margin: 0 1mm 1mm 0;
        text-align: center;
        vertical-align: top;
    }
    .label .code { font-weight: bold; font-size: 7pt; margin-top: 1mm; }
    .label .meta { font-size: 6.5pt; color: #333; }
    img { width: 44mm; height: auto; }
</style>
</head>
<body>
    <div class="header" style="margin-bottom:4mm; font-size:9pt;">
        <strong>{{ $cutting->cut_no }}</strong> — {{ $labels->count() }} bundle labels
    </div>
    <div class="sheet">
        @foreach($labels as $label)
            <div class="label">
                <img src="data:image/png;base64,{{ $label['png'] }}" alt="barcode">
                <div class="code">{{ $label['code'] }}</div>
                <div class="meta">{{ $label['part'] }} / {{ $label['size'] }} / {{ $label['color'] }}</div>
                <div class="meta">Qty: {{ $label['qty'] }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
