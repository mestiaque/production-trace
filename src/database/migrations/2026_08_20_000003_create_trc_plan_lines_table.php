<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_plan_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_style_id')->constrained('trc_plan_styles')->cascadeOnDelete();
            $table->unsignedInteger('sl_no')->default(0);
            $table->string('po_number');
            // Soft reference to mer_colors.id (Merchandising package).
            $table->unsignedBigInteger('color_id');
            $table->foreignId('fabric_id')->nullable()->constrained('trc_fabrics')->nullOnDelete();
            $table->string('fabric_code')->nullable();
            $table->string('sample_rcv_status', 10)->default('no'); // yes, no
            $table->string('trim_card_rcv_status', 10)->default('no'); // yes, no
            // Server-recomputed from trc_plan_line_sizes on every save — never
            // trusted from client input.
            $table->unsignedInteger('total_order_qty')->default(0);

            // Sewing plan date block, in sheet order.
            $table->date('sample_send_date')->nullable();
            $table->date('pp_meeting_date')->nullable();
            $table->date('plan_cut_date')->nullable();
            $table->date('plan_cut_close_date')->nullable();
            $table->date('sewing_start_date')->nullable();
            $table->date('sewing_close_date')->nullable();
            $table->date('finishing_start_date')->nullable();
            $table->date('finishing_close_date')->nullable();
            $table->date('fri_date')->nullable();
            $table->date('shipment_date')->nullable();

            $table->text('remarks')->nullable();
            $table->string('status', 20)->default('pending'); // pending, in_cutting, in_sewing, in_finishing, inspected, packed, shipped, closed
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['plan_style_id', 'po_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_plan_lines');
    }
};
