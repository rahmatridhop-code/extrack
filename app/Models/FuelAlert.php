<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelAlert extends Model
{
    use HasFactory;

    protected $table = 'fuel_alerts';

    protected $fillable = [
        'excavator_id',
        'alert_type',
        'severity',
        'status',
        'fuel_before',
        'fuel_after',
        'drop_liters',
        'engine_status',
        'latitude',
        'longitude',
        'detected_at',
        'resolved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'fuel_before' => 'float',
            'fuel_after' => 'float',
            'drop_liters' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function excavator(): BelongsTo
    {
        return $this->belongsTo(Excavator::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', 'open');
    }

    public function scopeCritical(Builder $query): void
    {
        $query->where('severity', 'critical');
    }
}
