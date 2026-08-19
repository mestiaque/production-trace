<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §6 Module 10 + §12/§13: "seed the table into a
 * aql_tables reference table, don't hard-code" — ANSI/ASQ Z1.4 General
 * Inspection Level II, Normal single sampling, the commonly-published
 * garment-industry AQL 2.5 / 4.0 chart (lot-size bands → sample size →
 * accept/reject numbers). Seeded here at migration time since this is
 * static reference data, never edited through the UI — the same reason
 * lookup/rate tables are commonly seeded inline rather than via a
 * separate artisan db:seed step a fresh install could forget to run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_aql_tables', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('lot_min');
            $table->unsignedInteger('lot_max')->nullable(); // null = unbounded upper end
            $table->unsignedInteger('sample_size');
            $table->decimal('aql_level', 3, 1); // 2.5 or 4.0
            $table->unsignedInteger('accept_qty');
            $table->unsignedInteger('reject_qty');
            $table->timestamps();

            $table->unique(['lot_min', 'aql_level']);
        });

        $bands = [
            // [lot_min, lot_max, sample_size]
            [2, 8, 2], [9, 15, 3], [16, 25, 5], [26, 50, 8], [51, 90, 13],
            [91, 150, 20], [151, 280, 32], [281, 500, 50], [501, 1200, 80],
            [1201, 3200, 125], [3201, 10000, 200], [10001, 35000, 315],
            [35001, 150000, 500], [150001, 500000, 800], [500001, null, 1250],
        ];

        // [accept, reject] per sample size, AQL 2.5 and 4.0.
        $acRe = [
            2 => ['2.5' => [0, 1], '4.0' => [0, 1]],
            3 => ['2.5' => [0, 1], '4.0' => [0, 1]],
            5 => ['2.5' => [0, 1], '4.0' => [1, 2]],
            8 => ['2.5' => [0, 1], '4.0' => [1, 2]],
            13 => ['2.5' => [1, 2], '4.0' => [2, 3]],
            20 => ['2.5' => [1, 2], '4.0' => [3, 4]],
            32 => ['2.5' => [2, 3], '4.0' => [5, 6]],
            50 => ['2.5' => [3, 4], '4.0' => [7, 8]],
            80 => ['2.5' => [5, 6], '4.0' => [10, 11]],
            125 => ['2.5' => [7, 8], '4.0' => [14, 15]],
            200 => ['2.5' => [10, 11], '4.0' => [21, 22]],
            315 => ['2.5' => [14, 15], '4.0' => [21, 22]],
            500 => ['2.5' => [21, 22], '4.0' => [21, 22]],
            800 => ['2.5' => [21, 22], '4.0' => [21, 22]],
            1250 => ['2.5' => [21, 22], '4.0' => [21, 22]],
        ];

        $now = now();
        $rows = [];
        foreach ($bands as [$min, $max, $sampleSize]) {
            foreach (['2.5', '4.0'] as $level) {
                [$accept, $reject] = $acRe[$sampleSize][$level];
                $rows[] = [
                    'lot_min' => $min,
                    'lot_max' => $max,
                    'sample_size' => $sampleSize,
                    'aql_level' => $level,
                    'accept_qty' => $accept,
                    'reject_qty' => $reject,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('trc_aql_tables')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_aql_tables');
    }
};
