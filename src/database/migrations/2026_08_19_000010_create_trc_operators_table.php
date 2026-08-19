<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_operators', function (Blueprint $table) {
            $table->id();
            $table->string('card_no')->unique();
            $table->string('name');
            $table->foreignId('line_id')->nullable()->constrained('trc_lines')->nullOnDelete();
            $table->string('designation')->nullable();
            $table->string('grade')->nullable();
            $table->date('joining_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_operators');
    }
};
