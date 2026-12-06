<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_choices', function (Blueprint $table) {
            $table->unsignedTinyInteger('closeness')->nullable();
        });
        Schema::table('quiz_attempt_questions', function (Blueprint $table) {
            $table->json('choice_points')->nullable();
            $table->json('weather_context')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempt_questions', function (Blueprint $table) {
            $table->dropColumn(['choice_points', 'weather_context']);
        });
        Schema::table('question_choices', function (Blueprint $table) {
            $table->dropColumn('closeness');
        });
    }
};
