<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('exercise_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['graded', 'awaiting_self_assessment', 'self_assessed']);
            // The validated answer, shaped by the exercise type.
            $table->jsonb('answer');
            // 0-100; null while a self-assessment is pending.
            $table->unsignedSmallInteger('score')->nullable();
            // True only for a fully right auto-graded answer; null for self-assessed ones.
            $table->boolean('is_correct')->nullable();
            // Per-item breakdown, or the rubric points of a self-assessment.
            $table->jsonb('feedback')->nullable();
            // Relative to the private `learner-audio` disk, never a URL.
            $table->string('audio_path')->nullable();
            $table->timestamps();

            // The last attempt per exercise and the history of one exercise.
            $table->index(['user_id', 'exercise_id', 'created_at']);
        });

        DB::statement('ALTER TABLE exercise_attempts ADD CONSTRAINT exercise_attempts_score_range CHECK (score BETWEEN 0 AND 100)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercise_attempts');
    }
};
