<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §5.11 — generic daily target entry feeding Module 16's
 * Target column for processes that don't already have their own target
 * table (P8 built trc_sewing_hourly_targets for sewing specifically;
 * this is the general-purpose one for Cutting/Embroidery/Wash/Print/
 * Finishing/Buyer QC/Packing).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_daily_targets', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('plan_line_id')->nullable();
            $table->unsignedBigInteger('line_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('stage', 30); // cutting, embroidery, sewing, washing, printing, finishing, buyer_qc, packing
            $table->unsignedInteger('target_qty')->default(0);
            $table->unsignedBigInteger('set_by')->nullable();
            $table->timestamps();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->nullOnDelete();
            $table->foreign('line_id')->references('id')->on('trc_lines')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('trc_departments')->nullOnDelete();
            $table->unique(['date', 'plan_line_id', 'line_id', 'department_id', 'stage'], 'trc_daily_targets_unique_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_daily_targets');
    }
};
