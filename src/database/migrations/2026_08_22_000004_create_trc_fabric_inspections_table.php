<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_fabric_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fabric_roll_id')->constrained('trc_fabric_rolls')->cascadeOnDelete();
            $table->date('inspection_date');
            $table->decimal('inspected_qty', 12, 4); // yards
            $table->unsignedInteger('defect_points')->default(0);
            $table->decimal('points_per_100sqyd', 8, 2)->default(0);
            $table->string('shade_result', 20)->nullable(); // pass, fail
            $table->string('width_result', 20)->nullable();
            $table->string('gsm_result', 20)->nullable();
            $table->string('shrinkage_result', 20)->nullable();
            $table->string('result', 20); // pass, hold, reject
            $table->foreignId('inspector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_fabric_inspections');
    }
};
