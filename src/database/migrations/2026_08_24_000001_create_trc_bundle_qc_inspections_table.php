<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_bundle_qc_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained('trc_bundles')->restrictOnDelete();
            $table->date('inspection_date');
            $table->unsignedInteger('inspected_qty')->default(0);
            $table->unsignedInteger('pass_qty')->default(0);
            $table->unsignedInteger('reject_qty')->default(0);
            $table->unsignedInteger('rework_qty')->default(0);
            $table->foreignId('inspector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('result', 20); // pass, partial, fail
            // true when this pass is re-inspecting replacement-cutting
            // pieces rather than the bundle's original cut.
            $table->boolean('is_replacement_pass')->default(false);
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_bundle_qc_inspections');
    }
};
