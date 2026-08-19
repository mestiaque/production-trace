<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hourly-aggregated rollup of garment output scans (one row per line +
 * plan_line + size + operator + date + hour_slot), upserted on every
 * garment scan-out — feeds Screen C's target-vs-output board without
 * having to re-aggregate trc_stage_scans/trc_garment_units on every
 * render.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_sewing_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('trc_lines')->restrictOnDelete();
            $table->unsignedBigInteger('plan_line_id');
            $table->unsignedBigInteger('size_id');
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->date('output_date');
            $table->unsignedTinyInteger('hour_slot');
            $table->unsignedInteger('output_qty')->default(0);
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->timestamps();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
            $table->unique(['line_id', 'plan_line_id', 'size_id', 'operator_id', 'output_date', 'hour_slot'], 'trc_sewing_outputs_unique_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_sewing_outputs');
    }
};
