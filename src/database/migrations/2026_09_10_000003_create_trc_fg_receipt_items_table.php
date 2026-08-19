<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §6 Module 14: "only closed cartons from approved
 * packing lists are accepted" — a carton reaching "closed" status could
 * only happen because every piece in it passed the P12 buyer-approval
 * release gate at pack time (P13), so no separate "packing list approved"
 * flag is needed here; the unique on carton_id also enforces "a carton
 * is received exactly once".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_fg_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fg_receipt_id')->constrained('trc_fg_receipts')->cascadeOnDelete();
            $table->unsignedBigInteger('carton_id')->unique();
            $table->unsignedBigInteger('location_id');
            $table->timestamps();

            $table->foreign('carton_id')->references('id')->on('trc_cartons')->restrictOnDelete();
            $table->foreign('location_id')->references('id')->on('trc_locations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_fg_receipt_items');
    }
};
