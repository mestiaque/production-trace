<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_cuttings', function (Blueprint $table) {
            $table->id();
            $table->string('cut_no')->unique();
            $table->foreignId('plan_line_id')->constrained('trc_plan_lines')->restrictOnDelete();
            $table->date('cut_date');
            $table->string('table_no')->nullable();
            $table->string('lay_no')->nullable();
            $table->decimal('marker_length', 10, 2)->nullable();
            $table->unsignedInteger('layer_qty')->nullable();
            $table->foreignId('fabric_issue_id')->nullable()->constrained('trc_fabric_issues')->nullOnDelete();
            $table->foreignId('cut_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('open'); // open, completed, closed
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_cuttings');
    }
};
