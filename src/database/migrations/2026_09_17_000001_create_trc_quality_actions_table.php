<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Backs the Daily Quality DHU & RFT Report's Root Cause / Corrective
 * Action / Owner / Due Date / Action Status columns — nothing in the
 * existing QC tables (trc_bundle_qc_inspections, trc_buyer_inspections,
 * etc.) tracks a corrective-action workflow, so this is a small,
 * independent CAPA log keyed by date/process/defect rather than a
 * quantity-bearing production fact.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_quality_actions', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('plan_line_id')->nullable();
            $table->unsignedBigInteger('line_id')->nullable();
            $table->string('process', 30); // cutting, embroidery, sewing, washing, printing, finishing, buyer_qc, packing
            $table->unsignedBigInteger('defect_type_id')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('corrective_action')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('open'); // open, in_progress, closed
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->nullOnDelete();
            $table->foreign('line_id')->references('id')->on('trc_lines')->nullOnDelete();
            $table->foreign('defect_type_id')->references('id')->on('trc_defect_types')->nullOnDelete();
            $table->index(['date', 'process']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_quality_actions');
    }
};
