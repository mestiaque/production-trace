<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { margin: 0; padding: 4mm; font-family: Helvetica, Arial, sans-serif; }
    .card { border: 1px solid #333; border-radius: 3mm; padding: 3mm; text-align: center; }
    .name { font-size: 13pt; font-weight: bold; margin-bottom: 1mm; }
    .card-no { font-size: 10pt; color: #444; margin-bottom: 2mm; }
    .line { font-size: 9pt; color: #666; margin-top: 1mm; }
    img { max-width: 100%; }
</style>
</head>
<body>
    <div class="card">
        <div class="name">{{ $operator->name }}</div>
        <div class="card-no">{{ $code }}</div>
        <img src="data:image/png;base64,{{ $barcodePng }}" alt="barcode">
        @if($operator->line)
            <div class="line">Line: {{ $operator->line->name }}</div>
        @endif
        @if($operator->designation)
            <div class="line">{{ $operator->designation }}</div>
        @endif
    </div>
</body>
</html>
