<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trc_plan_lines', function (Blueprint $table) {
            // Soft reference to mer_orders.id (Merchandising package) — set
            // when this line was imported from a Merchandising PO, so the
            // import screen can exclude POs already pulled in.
            $table->unsignedBigInteger('merch_order_id')->nullable()->after('po_number');
        });
    }

    public function down(): void
    {
        Schema::table('trc_plan_lines', function (Blueprint $table) {
            $table->dropColumn('merch_order_id');
        });
    }
};
