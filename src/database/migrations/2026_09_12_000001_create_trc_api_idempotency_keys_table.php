<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * work/prompt2.md §6 Module 15 API: "Offline queue with idempotency key
 * so a re-sent scan never double-counts." Every /api/production-trace/scan
 * request carries a client-generated idempotency_key; the first successful
 * call stores its response here keyed on that value, and any retry with
 * the same key returns the stored response instead of re-executing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_api_idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 100)->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trc_api_idempotency_keys');
    }
};
