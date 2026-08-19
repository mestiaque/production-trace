<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_garment_process_qc_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garment_process_qc_id')->constrained('trc_garment_process_qc')->cascadeOnDelete();
            $table->unsignedBigInteger('defect_type_id')->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->string('remarks', 255)->nullable();
            $table->timestamps();

            $table->foreign('defect_type_id')->references('id')->on('trc_defect_types')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_garment_process_qc_defects');
    }
};
