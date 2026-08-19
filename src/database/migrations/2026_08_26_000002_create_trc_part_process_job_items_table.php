<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_part_process_job_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('trc_part_process_jobs')->cascadeOnDelete();
            $table->unsignedBigInteger('bundle_id');
            $table->unsignedInteger('issue_qty');
            $table->unsignedInteger('receive_qty')->default(0);
            $table->unsignedInteger('loss_qty')->default(0);
            $table->unsignedInteger('reject_qty')->default(0);
            $table->string('status', 15)->default('issued'); // issued, received, closed
            $table->timestamps();

            $table->foreign('bundle_id')->references('id')->on('trc_bundles')->restrictOnDelete();
            $table->unique(['job_id', 'bundle_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_part_process_job_items');
    }
};
