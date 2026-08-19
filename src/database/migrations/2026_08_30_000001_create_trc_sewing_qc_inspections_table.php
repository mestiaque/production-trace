<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_sewing_qc_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // inline, endline
            $table->foreignId('line_id')->constrained('trc_lines')->restrictOnDelete();
            $table->unsignedBigInteger('plan_line_id');
            $table->unsignedBigInteger('size_id')->nullable();
            $table->date('inspection_date');
            $table->unsignedTinyInteger('hour_slot');
            $table->unsignedInteger('inspected_qty')->default(0);
            $table->unsignedInteger('pass_qty')->default(0);
            $table->unsignedInteger('defect_qty')->default(0);
            $table->unsignedInteger('rework_qty')->default(0);
            $table->unsignedInteger('reject_qty')->default(0);
            $table->decimal('dhu', 6, 2)->default(0);
            $table->unsignedBigInteger('inspector_id')->nullable();
            $table->string('result', 10)->nullable(); // pass, fail
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
            $table->index(['type', 'line_id', 'plan_line_id', 'size_id', 'inspection_date', 'hour_slot'], 'trc_sewing_qc_insp_rollup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_sewing_qc_inspections');
    }
};
