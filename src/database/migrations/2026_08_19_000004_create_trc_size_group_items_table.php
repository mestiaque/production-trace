<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_size_group_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('size_group_id')->constrained('trc_size_groups')->cascadeOnDelete();
            // Soft reference to mer_sizes.id (Merchandising package) — no FK
            // constraint, matching the cross-package reference pattern
            // already used throughout production-sfl (e.g. order_id).
            $table->unsignedBigInteger('size_id');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['size_group_id', 'size_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_size_group_items');
    }
};
