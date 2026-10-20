<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->unique()->constrained('attempts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('track', ['basic', 'advanced']);
            $table->string('cert_code')->unique();
            $table->decimal('score_pct', 5, 2)->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->string('pdf_path')->nullable();
            $table->date('issued_date');
            $table->timestamps();

            $table->index(['user_id', 'track']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
