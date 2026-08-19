<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_carton_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_id')->constrained('trc_cartons')->cascadeOnDelete();
            $table->unsignedBigInteger('size_id');
            $table->unsignedBigInteger('color_id')->nullable();
            $table->unsignedInteger('qty')->default(0);
            $table->timestamps();

            $table->unique(['carton_id', 'size_id', 'color_id'], 'trc_carton_items_unique_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_carton_items');
    }
};
