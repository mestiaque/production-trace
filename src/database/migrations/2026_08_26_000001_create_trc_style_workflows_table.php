<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt.md §8 WORKFLOW ENGINE: "style_workflows overrides the route
 * per style ... Never hard-code the production sequence." A NULL style_id
 * row is the fallback/default route used by any style with no override —
 * this keeps every style behaving exactly as before (all active stages,
 * in trc_workflow_stages.sequence order) until someone deliberately
 * configures a style-specific route.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_style_workflows', function (Blueprint $table) {
            $table->id();
            // Soft reference to mer_styles.id (Merchandising package) —
            // nullable = the default route applied to any style without
            // its own override.
            $table->unsignedBigInteger('style_id')->nullable();
            $table->foreignId('workflow_stage_id')->constrained('trc_workflow_stages')->cascadeOnDelete();
            $table->unsignedInteger('sequence')->default(0);
            $table->boolean('is_required')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['style_id', 'workflow_stage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_style_workflows');
    }
};
