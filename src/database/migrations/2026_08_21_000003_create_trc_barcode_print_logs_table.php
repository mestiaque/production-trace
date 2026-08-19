<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_barcode_print_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barcode_id')->constrained('trc_barcodes')->restrictOnDelete();
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('printed_at');
            $table->unsignedInteger('copies')->default(1);
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_barcode_print_logs');
    }
};
