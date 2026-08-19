<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_buyer_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_no', 30)->unique();
            $table->unsignedBigInteger('plan_line_id');
            $table->unsignedBigInteger('buyer_id')->nullable();
            $table->string('inspector_name', 150)->nullable();
            $table->string('inspection_type', 10); // inline, midline, final, fri
            $table->date('inspection_date');
            $table->unsignedInteger('offered_qty');
            $table->unsignedInteger('inspected_qty');
            $table->decimal('aql_level', 3, 1)->nullable();
            $table->unsignedInteger('sample_size')->nullable();
            $table->unsignedInteger('critical_found')->default(0);
            $table->unsignedInteger('major_found')->default(0);
            $table->unsignedInteger('minor_found')->default(0);
            $table->string('result', 10); // approved, hold, rejected
            $table->string('report_ref', 100)->nullable();
            $table->string('report_file', 255)->nullable();
            $table->unsignedBigInteger('parent_inspection_id')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
            $table->foreign('parent_inspection_id')->references('id')->on('trc_buyer_inspections')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_buyer_inspections');
    }
};
