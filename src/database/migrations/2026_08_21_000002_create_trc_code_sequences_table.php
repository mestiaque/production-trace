<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_code_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50);
            $table->string('year', 4)->nullable();
            $table->unsignedInteger('last_no')->default(0);
            $table->timestamps();

            $table->unique(['key', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_code_sequences');
    }
};
