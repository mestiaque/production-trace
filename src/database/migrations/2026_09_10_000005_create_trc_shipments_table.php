<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scoped to one plan_line per shipment (the "plan_id for a combined
 * multi-line shipment" alternative in §5.10 is not built here — the same
 * single-plan-line scoping every other module in this package uses).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_no', 30)->unique();
            $table->unsignedBigInteger('plan_line_id');
            $table->unsignedBigInteger('buyer_id')->nullable();
            $table->string('invoice_no', 60)->nullable();
            $table->string('lc_no', 60)->nullable();
            $table->string('bl_no', 60)->nullable();
            $table->date('ex_factory_date')->nullable();
            $table->date('shipment_date')->nullable();
            $table->string('destination', 150)->nullable();
            $table->unsignedInteger('total_cartons')->default(0);
            $table->unsignedInteger('total_qty')->default(0);
            $table->string('status', 15)->default('draft'); // draft, dispatched, delivered
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('plan_line_id')->references('id')->on('trc_plan_lines')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_shipments');
    }
};
