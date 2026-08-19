<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_production_plans', function (Blueprint $table) {
            $table->id();
            $table->string('plan_no')->unique();
            // Soft reference to mer_buyers.id (Merchandising package).
            $table->unsignedBigInteger('buyer_id');
            $table->foreignId('product_id')->constrained('trc_products')->restrictOnDelete();
            $table->foreignId('season_id')->nullable()->constrained('trc_seasons')->nullOnDelete();
            $table->foreignId('size_group_id')->constrained('trc_size_groups')->restrictOnDelete();
            $table->date('up_date');
            $table->string('order_ref')->nullable();
            $table->string('status', 20)->default('draft'); // draft, confirmed, in_production, closed, cancelled
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_production_plans');
    }
};
