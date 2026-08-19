<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_style_parts', function (Blueprint $table) {
            $table->id();
            // Soft reference to mer_styles.id (Merchandising package).
            $table->unsignedBigInteger('style_id');
            $table->foreignId('part_id')->constrained('trc_parts')->restrictOnDelete();
            $table->unsignedInteger('qty_per_garment')->default(1);
            $table->boolean('requires_embroidery')->default(false);
            $table->boolean('requires_print')->default(false);
            $table->boolean('is_critical')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['style_id', 'part_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_style_parts');
    }
};
