<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempt_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('quiz_attempt_id')
                ->constrained('quiz_attempts')
                ->cascadeOnDelete();

            $table->foreignId('question_id')
                ->nullable()
                ->constrained('questions')
                ->nullOnDelete();

            $table->unsignedSmallInteger('position');

            $table->string('question_code');
            $table->string('category');
            $table->string('difficulty');

            $table->text('scenario');
            $table->text('explanation');
            $table->text('source_url')->nullable();

            $table->json('choices');

            $table->unsignedTinyInteger('correct_choice_index');

            $table->unsignedTinyInteger('selected_choice_index')
                ->nullable();

            $table->boolean('is_correct')->nullable();

            $table->timestamp('answered_at')->nullable();

            $table->timestamps();

            $table->unique([
                'quiz_attempt_id',
                'position',
            ]);

            $table->unique([
                'quiz_attempt_id',
                'question_code',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_questions');
    }
};
