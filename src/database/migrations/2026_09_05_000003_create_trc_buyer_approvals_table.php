<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §5.9 HARD GATE: released_qty here is the only quantity
 * Packing (P13) may ever consume — see BuyerApprovalGateService, built in
 * this same phase so the gate exists before Packing does.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_buyer_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_inspection_id')->unique()->constrained('trc_buyer_inspections')->cascadeOnDelete();
            $table->unsignedInteger('approved_qty')->default(0);
            $table->unsignedInteger('hold_qty')->default(0);
            $table->unsignedInteger('rejected_qty')->default(0);
            $table->unsignedInteger('released_qty')->default(0);
            $table->unsignedBigInteger('released_by')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->text('corrective_action')->nullable();
            $table->boolean('re_inspection_required')->default(false);
            $table->string('status', 15)->default('pending'); // released, pending, re_inspection
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_buyer_approvals');
    }
};
