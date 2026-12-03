<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weather_records', function (Blueprint $table) {
            $table->foreignId('location_id')
                ->constrained('locations')
                ->cascadeOnDelete();

            $table->date('date');

            $table->decimal('temperature_max', 6, 2)->nullable();
            $table->decimal('temperature_min', 6, 2)->nullable();
            $table->decimal('precipitation', 8, 2)->nullable();
            $table->decimal('wind_speed_max', 7, 2)->nullable();
            $table->decimal('wind_gusts_max', 7, 2)->nullable();
            $table->unsignedSmallInteger('weather_code')->nullable();

            $table->unique(['location_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('weather_records', function (Blueprint $table) {
            $table->dropUnique(['location_id', 'date']);
            $table->dropConstrainedForeignId('location_id');

            $table->dropColumn([
                'date',
                'temperature_max',
                'temperature_min',
                'precipitation',
                'wind_speed_max',
                'wind_gusts_max',
                'weather_code',
            ]);
        });
    }
};
