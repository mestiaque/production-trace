<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_fabric_rolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fabric_receipt_item_id')->constrained('trc_fabric_receipt_items')->restrictOnDelete();
            $table->foreignId('plan_line_id')->constrained('trc_plan_lines')->restrictOnDelete();
            $table->string('roll_no');
            $table->string('code')->unique(); // barcode value, e.g. FR2600014-0007
            $table->string('shade')->nullable();
            $table->string('batch_lot')->nullable();
            $table->decimal('qty', 12, 4)->default(0);
            $table->string('uom', 20)->default('yds');
            $table->decimal('width', 8, 2)->nullable(); // inches — the 4-point formula expects inches
            $table->decimal('gsm', 8, 2)->nullable();
            $table->foreignId('location_id')->nullable()->constrained('trc_locations')->nullOnDelete();
            $table->string('qc_status', 20)->default('pending'); // pending, pass, hold, reject
            $table->decimal('balance_qty', 12, 4)->default(0);
            $table->string('status', 20)->default('in_store'); // in_store, issued, consumed, returned
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_fabric_rolls');
    }
};
