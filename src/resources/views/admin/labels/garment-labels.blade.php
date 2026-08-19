<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 5mm; }
    body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 7pt; }
    .sheet { display: block; }
    .label {
        display: inline-block;
        width: 40mm; height: 20mm;
        border: 0.3mm solid #999;
        box-sizing: border-box;
        padding: 1mm;
        margin: 0 1mm 1mm 0;
        text-align: center;
        vertical-align: top;
    }
    .label .code { font-weight: bold; font-size: 6.5pt; margin-top: 0.5mm; }
    .label .meta { font-size: 6pt; color: #333; }
    img { width: 34mm; height: auto; }
</style>
</head>
<body>
    <div class="header" style="margin-bottom:4mm; font-size:9pt;">
        <strong>{{ $plan->plan_no }}</strong> — {{ $plan->buyer->name ?? '' }} — {{ $labels->count() }} piece labels
    </div>
    <div class="sheet">
        @foreach($labels as $label)
            <div class="label">
                <img src="data:image/png;base64,{{ $label['png'] }}" alt="barcode">
                <div class="code">{{ $label['code'] }}</div>
                <div class="meta">{{ $label['style'] }} / {{ $label['color'] }} / {{ $label['size'] }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
