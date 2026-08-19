<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_internal_final_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internal_final_inspection_id')->constrained('trc_internal_final_inspections')->cascadeOnDelete();
            $table->unsignedBigInteger('defect_type_id')->nullable();
            $table->string('severity', 10); // critical, major, minor
            $table->unsignedInteger('qty')->default(1);
            $table->string('remarks', 255)->nullable();
            $table->timestamps();

            $table->foreign('defect_type_id')->references('id')->on('trc_defect_types')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_internal_final_defects');
    }
};
