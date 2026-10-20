<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('track', ['basic', 'advanced']);
            $table->enum('status', ['started', 'completed'])->default('started');
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->unsignedInteger('unanswered_count')->default(0);
            $table->unsignedInteger('time_used_seconds')->default(0);
            $table->boolean('passed')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('lock_until')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'track']);
            $table->index('lock_until');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempts');
    }
};
