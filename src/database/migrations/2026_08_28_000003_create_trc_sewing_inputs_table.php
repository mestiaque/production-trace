<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_sewing_inputs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bundle_id');
            $table->foreignId('line_id')->constrained('trc_lines')->restrictOnDelete();
            $table->unsignedBigInteger('plan_line_id');
            $table->date('input_date');
            $table->unsignedInteger('input_qty');
            $table->unsignedBigInteger('scanned_by')->nullable();
            $table->dateTime('scanned_at');
            $table->timestamps();

            $table->foreign('bundle_id')->references('id')->on('trc_bundles')->restrictOnDelete();
            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
            // One bundle can only ever be input to sewing once — stronger
            // than work/prompt2.md §5.6's literal U(bundle_id, line_id),
            // matching the module's own guard text ("not already input to
            // another line") as an actual DB constraint, not just app code.
            $table->unique('bundle_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_sewing_inputs');
    }
};
