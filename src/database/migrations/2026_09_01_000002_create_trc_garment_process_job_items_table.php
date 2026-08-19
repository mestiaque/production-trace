<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_garment_process_job_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('trc_garment_process_jobs')->cascadeOnDelete();
            $table->unsignedBigInteger('garment_unit_id');
            $table->string('status', 15)->default('issued'); // issued, received, loss, reject
            $table->timestamps();

            $table->foreign('garment_unit_id')->references('id')->on('trc_garment_units')->restrictOnDelete();
            $table->unique(['job_id', 'garment_unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_garment_process_job_items');
    }
};
