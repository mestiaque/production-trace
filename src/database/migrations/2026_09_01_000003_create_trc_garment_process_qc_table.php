<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_garment_process_qc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_item_id')->constrained('trc_garment_process_job_items')->cascadeOnDelete();
            $table->unsignedBigInteger('garment_unit_id');
            $table->string('result', 10); // pass, hold, rewash, reject
            $table->string('shade_result', 10)->nullable();
            $table->string('hand_feel_result', 10)->nullable();
            $table->string('shrinkage_result', 10)->nullable();
            $table->string('measurement_result', 10)->nullable();
            $table->unsignedBigInteger('inspector_id')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('garment_unit_id')->references('id')->on('trc_garment_units')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_garment_process_qc');
    }
};
