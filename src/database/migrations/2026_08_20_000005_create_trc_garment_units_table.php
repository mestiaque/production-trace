<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_garment_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_line_size_id')->constrained('trc_plan_line_sizes')->restrictOnDelete();
            $table->string('code')->unique();
            $table->unsignedInteger('serial');
            $table->string('current_stage', 20)->default('created');
            // created, sewing, sewing_qc, washing, printing, finishing, final_qc,
            // buyer_qc, approved, packed, fg, shipped, rejected
            $table->string('status', 20)->default('active'); // active, rework, rejected, lost

            // Set by later-phase modules (sewing scan, etc.) — plain nullable
            // columns, no FK yet (bundle/carton tables don't exist until a
            // later phase; line/operator are soft refs to trc_lines/trc_operators).
            $table->unsignedBigInteger('line_id')->nullable();
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->unsignedBigInteger('bundle_id')->nullable();
            $table->unsignedBigInteger('carton_id')->nullable();

            $table->timestamp('sewn_at')->nullable();
            $table->timestamp('qc_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('packed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['plan_line_size_id', 'serial']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_garment_units');
    }
};
