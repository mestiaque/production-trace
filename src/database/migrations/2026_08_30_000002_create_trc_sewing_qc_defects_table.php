<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_sewing_qc_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sewing_qc_inspection_id')->constrained('trc_sewing_qc_inspections')->cascadeOnDelete();
            $table->unsignedBigInteger('defect_type_id')->nullable();
            $table->unsignedBigInteger('garment_unit_id')->nullable();
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->string('action', 20); // rework, reject, pass_after_rework
            $table->timestamps();

            $table->foreign('defect_type_id')->references('id')->on('trc_defect_types')->nullOnDelete();
            $table->foreign('garment_unit_id')->references('id')->on('trc_garment_units')->nullOnDelete();
            $table->foreign('operator_id')->references('id')->on('trc_operators')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_sewing_qc_defects');
    }
};
