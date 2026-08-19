<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_fabric_issue_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fabric_issue_id')->constrained('trc_fabric_issues')->cascadeOnDelete();
            $table->foreignId('fabric_roll_id')->constrained('trc_fabric_rolls')->restrictOnDelete();
            $table->decimal('issued_qty', 12, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_fabric_issue_items');
    }
};
