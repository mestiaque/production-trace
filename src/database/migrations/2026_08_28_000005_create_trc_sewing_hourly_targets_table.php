<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_sewing_hourly_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('trc_lines')->restrictOnDelete();
            $table->unsignedBigInteger('plan_line_id')->nullable();
            $table->date('date');
            $table->unsignedTinyInteger('hour_slot');
            $table->unsignedInteger('target_qty')->default(0);
            $table->unsignedInteger('achieved_qty')->default(0);
            $table->unsignedBigInteger('set_by')->nullable();
            $table->timestamps();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->nullOnDelete();
            $table->unique(['line_id', 'date', 'hour_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_sewing_hourly_targets');
    }
};
