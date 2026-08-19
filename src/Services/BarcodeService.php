<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcBarcode;
use ME\ProductionTrace\Models\TrcBarcodePrintLog;

/**
 * The universal barcode resolver — work/prompt2.md §4.1. Every
 * barcode-bearing model (garment unit now; fabric roll/bundle/carton in
 * later phases) gets one trc_barcodes row here rather than each module
 * inventing its own scan/print bookkeeping.
 */
class BarcodeService
{
    public function issue(Model $model, string $code, string $type): TrcBarcode
    {
        return TrcBarcode::create([
            'code' => $code,
            'type' => $type,
            'barcodeable_type' => get_class($model),
            'barcodeable_id' => $model->getKey(),
            'is_active' => true,
        ]);
    }

    /**
     * @param array $rows Each row: ['code' => ..., 'type' => ..., 'barcodeable_type' => ..., 'barcodeable_id' => ...]
     */
    public function issueBulk(array $rows): void
    {
        if (empty($rows)) {
            return;
        }

        $now = now();
        foreach ($rows as &$row) {
            $row['is_active'] = 1;
            $row['printed_count'] = 0;
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }
        unset($row);

        DB::table('trc_barcodes')->insert($rows);
    }

    public function resolve(string $code): ?TrcBarcode
    {
        return TrcBarcode::query()->active()->where('code', trim($code))->with('barcodeable')->first();
    }

    public function reprint(TrcBarcode $barcode, User $user, int $copies = 1, ?string $reason = null): void
    {
        DB::transaction(function () use ($barcode, $user, $copies, $reason) {
            $barcode->increment('printed_count', $copies);

            TrcBarcodePrintLog::create([
                'barcode_id' => $barcode->id,
                'printed_by' => $user->id,
                'printed_at' => now(),
                'copies' => $copies,
                'reason' => $reason,
            ]);
        });
    }
}
