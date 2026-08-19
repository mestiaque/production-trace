<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §6 Module 14 — "order closure when shipped_qty >=
 * order_qty (or manual short-close with reason)". shipped_qty is a
 * denormalized rollup (order_qty already lives here as total_order_qty
 * from P2), updated by ShipmentService on dispatch.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trc_plan_lines', function (Blueprint $table) {
            $table->unsignedInteger('shipped_qty')->default(0)->after('total_order_qty');
            $table->dateTime('closed_at')->nullable()->after('status');
            $table->text('closed_reason')->nullable()->after('closed_at');
        });
    }

    public function down(): void
    {
        Schema::table('trc_plan_lines', function (Blueprint $table) {
            $table->dropColumn(['shipped_qty', 'closed_at', 'closed_reason']);
        });
    }
};
