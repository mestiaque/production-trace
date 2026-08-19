<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_plan_line_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_line_id')->constrained('trc_plan_lines')->cascadeOnDelete();
            // Soft reference to mer_sizes.id (Merchandising package).
            $table->unsignedBigInteger('size_id');
            $table->unsignedInteger('order_qty')->default(0);

            // Progress roll-up columns — written by later-phase modules
            // (cutting/sewing/QC/packing/shipment), not by this Plan screen.
            $table->unsignedInteger('cut_qty')->default(0);
            $table->unsignedInteger('sewn_qty')->default(0);
            $table->unsignedInteger('finished_qty')->default(0);
            $table->unsignedInteger('passed_qty')->default(0);
            $table->unsignedInteger('approved_qty')->default(0);
            $table->unsignedInteger('packed_qty')->default(0);
            $table->unsignedInteger('shipped_qty')->default(0);
            $table->unsignedInteger('reject_qty')->default(0);

            $table->timestamps();

            $table->unique(['plan_line_id', 'size_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_plan_line_sizes');
    }
};
