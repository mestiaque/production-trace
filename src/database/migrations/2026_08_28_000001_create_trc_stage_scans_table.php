<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §5.11 — the universal, immutable scan log. Introduced in
 * P8 (Module 06 explicitly requires writing rows here for sewing input/
 * output) rather than retrofitted into P1-P7's stages, which stays a
 * scope trim: earlier phases have their own per-module history tables
 * (bundle_qc_inspections, part_process_qc, etc.) that already serve their
 * own screens. Full backfill/traceability rollup is P15's job.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_stage_scans', function (Blueprint $table) {
            $table->id();
            $table->string('barcode_code', 64)->index();
            $table->string('scannable_type', 100);
            $table->unsignedBigInteger('scannable_id');
            $table->string('stage', 20);
            $table->string('action', 15); // in, out, qc_pass, qc_fail, rework, reject, pack, ship
            $table->unsignedBigInteger('line_id')->nullable();
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->unsignedBigInteger('plan_line_id')->nullable();
            $table->unsignedBigInteger('size_id')->nullable();
            $table->integer('qty')->default(1);
            $table->unsignedBigInteger('scanned_by')->nullable();
            $table->dateTime('scanned_at');
            $table->string('device', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            // No DB-level uniqueness on (scannable, stage, action): the log
            // must stay append-only so a correction can be written as a new
            // reversing row later. Duplicate-scan rejection (Module 06's
            // "same piece can't be scanned twice at the same stage") is
            // enforced in the service layer instead, the same way every
            // other hard gate in this package is.
            $table->index(['scannable_type', 'scannable_id']);
            $table->index(['stage', 'scanned_at']);
            $table->index(['plan_line_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_stage_scans');
    }
};
