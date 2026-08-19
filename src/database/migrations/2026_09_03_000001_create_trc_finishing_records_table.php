<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §6 Module 09 — one row per finishing attempt on one
 * garment piece: input scan opens the row, the sub-step checklist updates
 * it in place, output scan closes it with a result. A rework/reject
 * closes this attempt; a later re-attempt (after rework returns) opens a
 * fresh row rather than reusing this one, keeping each attempt auditable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_finishing_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('garment_unit_id');
            $table->unsignedBigInteger('plan_line_id');
            $table->unsignedBigInteger('size_id')->nullable();
            $table->dateTime('input_at');
            $table->boolean('thread_trimmed')->default(false);
            $table->boolean('measured')->default(false);
            $table->boolean('pressed')->default(false);
            $table->boolean('metal_detection_done')->default(false);
            $table->string('metal_detect_result', 10)->nullable(); // pass, fail
            $table->boolean('is_metal_blocked')->default(false);
            $table->unsignedBigInteger('metal_cleared_by')->nullable();
            $table->dateTime('metal_cleared_at')->nullable();
            $table->boolean('poly_ready')->default(false);
            $table->dateTime('output_at')->nullable();
            $table->string('result', 10)->default('pending'); // pending, pass, rework, reject
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('garment_unit_id')->references('id')->on('trc_garment_units')->restrictOnDelete();
            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
            $table->index(['garment_unit_id', 'result']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_finishing_records');
    }
};
