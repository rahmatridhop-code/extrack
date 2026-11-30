<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelReading extends Model
{
    use HasFactory;

    protected $table = 'fuel_readings';

    protected $fillable = [
        'excavator_id',
        'fuel_level',
        'status',
        'latitude',
        'longitude',
        'hour_meter',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'fuel_level' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'hour_meter' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function excavator(): BelongsTo
    {
        return $this->belongsTo(Excavator::class);
    }
}
