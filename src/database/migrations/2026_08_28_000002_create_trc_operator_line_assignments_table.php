<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_operator_line_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained('trc_operators')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('trc_lines')->restrictOnDelete();
            $table->date('date');
            $table->string('operation', 100)->nullable();
            $table->time('from_time')->nullable();
            $table->time('to_time')->nullable();
            $table->boolean('is_auto')->default(false);
            $table->timestamps();

            $table->unique(['operator_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_operator_line_assignments');
    }
};
