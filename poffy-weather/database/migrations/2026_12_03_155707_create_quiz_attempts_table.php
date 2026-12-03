<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();

            $table->uuid('uuid')->unique();
            $table->uuid('player_token')->index();

            $table->foreignId('location_id')
                ->constrained('locations')
                ->restrictOnDelete();

            $table->string('mode')->default('solo');
            $table->string('status')->default('in_progress');

            $table->unsignedSmallInteger('total_questions')
                ->default(10);

            $table->unsignedSmallInteger('correct_answers')
                ->default(0);

            $table->unsignedInteger('score')->default(0);

            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index([
                'player_token',
                'location_id',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
