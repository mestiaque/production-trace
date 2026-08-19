<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_cartons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packing_list_id')->constrained('trc_packing_lists')->cascadeOnDelete();
            $table->unsignedInteger('carton_no');
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('color_id')->nullable();
            // Locked on first scan for solid_size/solid_color pack types —
            // every later scan into this carton must match.
            $table->unsignedBigInteger('locked_size_id')->nullable();
            $table->unsignedBigInteger('locked_color_id')->nullable();
            $table->unsignedInteger('total_qty')->default(0);
            $table->decimal('gross_weight', 8, 3)->nullable();
            $table->decimal('net_weight', 8, 3)->nullable();
            $table->decimal('length', 8, 2)->nullable();
            $table->decimal('width', 8, 2)->nullable();
            $table->decimal('height', 8, 2)->nullable();
            $table->decimal('cbm', 10, 6)->nullable();
            $table->string('status', 15)->default('open'); // open, closed, fg_received, shipped
            $table->unsignedBigInteger('reopened_by')->nullable();
            $table->dateTime('reopened_at')->nullable();
            $table->unsignedInteger('reopen_count')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['packing_list_id', 'carton_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_cartons');
    }
};
