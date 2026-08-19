<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §6 Module 13 — scoped to one plan_line per packing
 * list (the "or plan_id for multi-line" alternative in §5.10 is not
 * built here, matching every other module's single-plan-line scoping
 * throughout this package).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_packing_lists', function (Blueprint $table) {
            $table->id();
            $table->string('pl_no', 30)->unique();
            $table->unsignedBigInteger('plan_line_id');
            $table->unsignedBigInteger('buyer_id')->nullable();
            $table->string('pack_type', 15); // solid_size, solid_color, ratio, assorted
            $table->date('pack_date');
            $table->unsignedInteger('total_cartons')->default(0);
            $table->unsignedInteger('total_qty')->default(0);
            $table->string('status', 15)->default('draft'); // draft, packing, completed, shipped
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_packing_lists');
    }
};
