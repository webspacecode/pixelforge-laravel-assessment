<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider_id')->unique();
            $table->string('idempotency_key')->unique();
            $table->string('status')->default('queued');
            $table->text('prompt');
            $table->string('size');
            $table->string('quality');
            $table->json('reference_images')->nullable();
            $table->json('usage')->nullable();
            $table->json('rates')->nullable();
            $table->text('error_message')->nullable();
            $table->string('image_url', 2048)->nullable();
            $table->timestamp('image_url_expires_at')->nullable();
            $table->unsignedBigInteger('estimated_provider_cost_nanos')->default(0);
            $table->unsignedBigInteger('estimated_user_cost_nanos')->default(0);
            $table->unsignedBigInteger('actual_provider_cost_nanos')->default(0);
            $table->unsignedBigInteger('actual_user_cost_nanos')->default(0);
            $table->unsignedBigInteger('reserved_user_cost_nanos')->default(0);
            $table->boolean('settled')->default(false);
            $table->timestamp('provider_created_at')->nullable();
            $table->timestamp('provider_started_at')->nullable();
            $table->timestamp('provider_completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generations');
    }
};
