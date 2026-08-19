<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_part_process_qc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_item_id')->constrained('trc_part_process_job_items')->cascadeOnDelete();
            $table->unsignedBigInteger('bundle_id');
            $table->unsignedInteger('inspected_qty');
            $table->unsignedInteger('pass_qty');
            $table->unsignedInteger('reject_qty');
            $table->unsignedInteger('rework_qty')->default(0);
            $table->unsignedBigInteger('inspector_id')->nullable();
            $table->string('result', 10); // pass, partial, fail
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('bundle_id')->references('id')->on('trc_bundles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_part_process_qc');
    }
};
