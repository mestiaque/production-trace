<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_plan_styles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_plan_id')->constrained('trc_production_plans')->cascadeOnDelete();
            // Soft reference to mer_styles.id (Merchandising package) — nullable,
            // a plan style can be entered before the Style master record exists.
            $table->unsignedBigInteger('style_id')->nullable();
            $table->string('style_name');
            $table->string('style_no')->nullable();
            $table->string('styling_confirmed', 10)->default('no'); // yes, no, partial
            $table->text('styling_note')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_plan_styles');
    }
};
