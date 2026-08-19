<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_cutting_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cutting_id')->constrained('trc_cuttings')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('trc_parts')->restrictOnDelete();
            // Soft reference to mer_sizes.id (Merchandising package).
            $table->unsignedBigInteger('size_id');
            $table->unsignedInteger('required_qty')->default(0); // plan_line_sizes.order_qty x style_parts.qty_per_garment
            $table->unsignedInteger('cut_qty')->default(0);
            $table->unsignedInteger('extra_qty')->default(0);
            $table->unsignedInteger('rejected_qty')->default(0);
            $table->unsignedInteger('replaced_qty')->default(0);
            $table->timestamps();

            $table->unique(['cutting_id', 'part_id', 'size_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_cutting_items');
    }
};
