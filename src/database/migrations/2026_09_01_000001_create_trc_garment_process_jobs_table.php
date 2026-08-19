<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §6 Module 08 (P10) — Washing & Garment Print. One
 * generic pair of tables parameterized by process_type (wash, print),
 * mirroring how Module 05's part_process_jobs covers embroidery+print at
 * the bundle level in P7 — the spec's own §5.7 says garment_print_jobs
 * are "same shape as wash", so a single table avoids duplicating it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_garment_process_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_no', 30)->unique();
            $table->string('process_type', 10); // wash, print
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->boolean('is_inhouse')->default(false);
            $table->unsignedBigInteger('plan_line_id');
            $table->date('issue_date');
            $table->date('expected_return_date')->nullable();
            $table->date('receive_date')->nullable();
            $table->string('status', 20)->default('issued'); // issued, partial_received, received, closed
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('vendor_id')->references('id')->on('trc_vendors')->nullOnDelete();
            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_garment_process_jobs');
    }
};
