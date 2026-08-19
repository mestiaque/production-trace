<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_fabric_inspection_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fabric_inspection_id')->constrained('trc_fabric_inspections')->cascadeOnDelete();
            $table->foreignId('defect_type_id')->nullable()->constrained('trc_defect_types')->nullOnDelete();
            // 4-point system size band -> point value: 3"=1, 6"=2, 9"=3, >9"=4
            $table->unsignedTinyInteger('point_value');
            $table->unsignedInteger('qty')->default(1);
            $table->string('position')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_fabric_inspection_defects');
    }
};
