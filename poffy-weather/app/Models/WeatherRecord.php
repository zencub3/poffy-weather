<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeatherRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'location_id',
        'date',
        'temperature_max',
        'temperature_min',
        'precipitation',
        'wind_speed_max',
        'wind_gusts_max',
        'weather_code',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'temperature_max' => 'float',
            'temperature_min' => 'float',
            'precipitation' => 'float',
            'wind_speed_max' => 'float',
            'wind_gusts_max' => 'float',
            'weather_code' => 'integer',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
