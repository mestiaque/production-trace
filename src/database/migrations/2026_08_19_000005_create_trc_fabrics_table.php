<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_fabrics', function (Blueprint $table) {
            $table->id();
            $table->string('fabric_code')->unique();
            $table->string('description')->nullable();
            $table->string('composition')->nullable();
            $table->decimal('gsm', 8, 2)->nullable();
            $table->decimal('width', 8, 2)->nullable();
            $table->string('construction')->nullable();
            $table->string('uom')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_fabrics');
    }
};
