<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_bundles', function (Blueprint $table) {
            $table->id();
            $table->string('bundle_no')->unique();
            $table->string('code')->unique(); // barcode value, same as bundle_no
            $table->foreignId('cutting_id')->constrained('trc_cuttings')->restrictOnDelete();
            $table->foreignId('cutting_item_id')->constrained('trc_cutting_items')->restrictOnDelete();
            $table->foreignId('part_id')->constrained('trc_parts')->restrictOnDelete();
            // Soft references to mer_sizes.id / mer_colors.id.
            $table->unsignedBigInteger('size_id');
            $table->unsignedBigInteger('color_id')->nullable();
            $table->foreignId('plan_line_id')->constrained('trc_plan_lines')->restrictOnDelete();
            $table->unsignedInteger('bundle_qty');
            $table->unsignedInteger('ok_qty')->default(0);
            $table->unsignedInteger('reject_qty')->default(0);
            $table->unsignedInteger('replaced_qty')->default(0);
            $table->boolean('requires_embroidery')->default(false);
            $table->boolean('requires_print')->default(false);
            $table->string('qc_status', 20)->default('pending'); // pending, passed, partial, failed
            $table->string('status', 20)->default('open'); // open, qc_pending, incomplete, complete, issued_embroidery, issued_print, issued_sewing, consumed
            $table->string('current_stage', 20)->default('cutting'); // cutting, cutting_qc, embroidery, embroidery_qc, print, print_qc, sewing, consumed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_bundles');
    }
};
