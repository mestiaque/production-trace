<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_rework_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('garment_unit_id')->nullable();
            $table->string('stage', 20);
            $table->unsignedBigInteger('defect_type_id')->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->dateTime('sent_at');
            $table->dateTime('returned_at')->nullable();
            $table->string('status', 15)->default('pending'); // pending, returned, rejected
            $table->unsignedBigInteger('by_user')->nullable();
            $table->timestamps();

            $table->foreign('garment_unit_id')->references('id')->on('trc_garment_units')->nullOnDelete();
            $table->foreign('defect_type_id')->references('id')->on('trc_defect_types')->nullOnDelete();
            $table->index(['garment_unit_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_rework_logs');
    }
};
