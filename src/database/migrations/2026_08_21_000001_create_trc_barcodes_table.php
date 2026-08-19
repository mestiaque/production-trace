<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_barcodes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('type', 20); // fabric_roll, bundle, garment, carton, operator, line
            $table->string('barcodeable_type');
            $table->unsignedBigInteger('barcodeable_id');
            $table->unsignedInteger('printed_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['barcodeable_type', 'barcodeable_id']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_barcodes');
    }
};
