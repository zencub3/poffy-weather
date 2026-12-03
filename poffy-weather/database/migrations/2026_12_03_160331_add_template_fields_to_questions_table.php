<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->boolean('is_dynamic')
                ->default(false);

            $table->string('weather_variable')
                ->nullable();

            $table->decimal('minimum_value', 10, 2)
                ->nullable();

            $table->decimal('maximum_value', 10, 2)
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn([
                'is_dynamic',
                'weather_variable',
                'minimum_value',
                'maximum_value',
            ]);
        });
    }
};
