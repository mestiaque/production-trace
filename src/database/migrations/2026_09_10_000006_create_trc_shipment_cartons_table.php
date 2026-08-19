<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_shipment_cartons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('trc_shipments')->cascadeOnDelete();
            $table->unsignedBigInteger('carton_id')->unique();
            $table->timestamps();

            $table->foreign('carton_id')->references('id')->on('trc_cartons')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_shipment_cartons');
    }
};
