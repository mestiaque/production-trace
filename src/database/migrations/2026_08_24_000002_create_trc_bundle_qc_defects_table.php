<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_bundle_qc_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_qc_inspection_id')->constrained('trc_bundle_qc_inspections')->cascadeOnDelete();
            $table->foreignId('defect_type_id')->nullable()->constrained('trc_defect_types')->nullOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_bundle_qc_defects');
    }
};
