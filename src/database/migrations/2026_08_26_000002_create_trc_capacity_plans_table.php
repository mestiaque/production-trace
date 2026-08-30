<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * GARMENTS_ERP_MASTER_PROMPT.md §8/§9 — IE / Capacity Planning. Persists
 * one line's capacity computation for one day (optionally against a
 * specific plan line/style), so IECalculationService's formulas aren't
 * just tested in isolation but actually drive a real screen: "Line X on
 * date Y has a manpower shortage of Z operators for this style."
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_capacity_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('trc_lines')->restrictOnDelete();
            $table->foreignId('plan_line_id')->nullable()->constrained('trc_plan_lines')->nullOnDelete();
            $table->date('plan_date');
            // Available Minutes = working_minutes_per_operator × operators_available,
            // matching the master prompt's "Capacity = Available Minutes ×
            // Efficiency ÷ SMV" once expressed per-operator.
            $table->unsignedInteger('working_minutes_per_operator')->default(480);
            $table->unsignedInteger('operators_available')->default(0);
            $table->decimal('efficiency_percent', 5, 2)->default(60);
            $table->decimal('smv', 8, 2);
            // Target output for the day, if planning is driven by a target
            // rather than by available operators — nullable because a plan
            // can instead just report the capacity a given headcount yields.
            $table->unsignedInteger('target_pieces')->nullable();
            // Server-computed by CapacityPlanningService — never hand-edited.
            $table->unsignedInteger('capacity_pieces')->default(0);
            $table->unsignedInteger('operators_required')->default(0);
            $table->unsignedInteger('shortage_operators')->default(0);
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['line_id', 'plan_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_capacity_plans');
    }
};
