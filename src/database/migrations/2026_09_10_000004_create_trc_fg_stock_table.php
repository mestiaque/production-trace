<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rollup fed by FgReceiptService on every FG receipt scan. A carton can
 * span multiple sizes (ratio/assorted packs), so carton_qty is
 * incremented once per size-row that carton contributes to at receive
 * time — a stated simplification: summing carton_qty across every size
 * bucket for a plan line will overcount distinct cartons when packs are
 * mixed-size, but each row still correctly answers "how many cartons at
 * this location touch this size", which is what the stock report needs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_fg_stock', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_line_id');
            $table->unsignedBigInteger('size_id');
            $table->unsignedBigInteger('color_id')->nullable();
            $table->unsignedBigInteger('location_id');
            $table->unsignedInteger('carton_qty')->default(0);
            $table->unsignedInteger('piece_qty')->default(0);
            $table->timestamps();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
            $table->foreign('location_id')->references('id')->on('trc_locations')->restrictOnDelete();
            $table->unique(['plan_line_id', 'size_id', 'color_id', 'location_id'], 'trc_fg_stock_unique_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_fg_stock');
    }
};
