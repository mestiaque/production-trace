<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_internal_final_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_no', 30)->unique();
            $table->unsignedBigInteger('plan_line_id');
            $table->date('inspection_date');
            $table->unsignedInteger('offered_qty');
            $table->decimal('aql_level', 3, 1);
            $table->unsignedInteger('sample_size');
            $table->unsignedInteger('critical_found')->default(0);
            $table->unsignedInteger('major_found')->default(0);
            $table->unsignedInteger('minor_found')->default(0);
            $table->unsignedInteger('accept_limit');
            $table->unsignedInteger('reject_limit');
            $table->string('result', 10); // pass, fail
            $table->unsignedInteger('released_qty')->default(0);
            $table->unsignedBigInteger('inspector_id')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_internal_final_inspections');
    }
};
