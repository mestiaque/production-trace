<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { margin: 0; padding: 2mm; font-family: Helvetica, Arial, sans-serif; font-size: 7pt; }
    .label { border: 0.3mm solid #333; padding: 2mm; text-align: center; }
    .code { font-weight: bold; font-size: 7pt; margin-top: 1mm; }
    .meta { font-size: 6.5pt; margin-top: 0.5mm; }
    img { max-width: 44mm; }
</style>
</head>
<body>
    <div class="label">
        <img src="data:image/png;base64,{{ $barcodePng }}" alt="barcode">
        <div class="code">{{ $bundle->code }}</div>
        <div class="meta">{{ $bundle->part->name ?? '' }} / {{ $bundle->size->name ?? '' }} / {{ $bundle->color->name ?? '' }}</div>
        <div class="meta">Qty: {{ $bundle->bundle_qty }} — {{ $bundle->cutting->cut_no ?? '' }}</div>
    </div>
</body>
</html>
