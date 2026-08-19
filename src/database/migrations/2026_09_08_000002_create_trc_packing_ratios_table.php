<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_packing_ratios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packing_list_id')->constrained('trc_packing_lists')->cascadeOnDelete();
            $table->unsignedBigInteger('size_id');
            $table->unsignedBigInteger('color_id')->nullable();
            $table->unsignedInteger('ratio_qty');
            $table->timestamps();

            $table->unique(['packing_list_id', 'size_id', 'color_id'], 'trc_packing_ratios_unique_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_packing_ratios');
    }
};
