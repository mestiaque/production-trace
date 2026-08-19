<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §6 Module 13 business rule: "A piece can belong to
 * exactly one open carton" — enforced with a DB-level unique on
 * garment_unit_id across the whole table (not scoped per carton), the
 * same "hard gate in the schema, not just the service" approach used for
 * sewing_inputs.bundle_id in P8.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_carton_garment_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_id')->constrained('trc_cartons')->cascadeOnDelete();
            $table->unsignedBigInteger('garment_unit_id')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_carton_garment_units');
    }
};
