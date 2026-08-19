<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_fabric_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fabric_receipt_id')->constrained('trc_fabric_receipts')->cascadeOnDelete();
            $table->foreignId('plan_line_id')->constrained('trc_plan_lines')->restrictOnDelete();
            $table->foreignId('fabric_id')->constrained('trc_fabrics')->restrictOnDelete();
            $table->string('lot')->nullable();
            $table->decimal('received_qty', 12, 4)->default(0);
            $table->string('uom', 20)->default('yds');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_fabric_receipt_items');
    }
};
