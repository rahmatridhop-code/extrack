<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Excavator extends Model
{
    use HasFactory;

    protected $table = 'excavators';

    protected $fillable = [
        'unit_code',
        'name',
        'model',
        'area',
        'latitude',
        'longitude',
        'package',
        'status',
        'fuel_level',
        'fuel_capacity',
        'seat_weight_kg',
        'operator_detected',
        'operator_agreement',
        'vision_confidence',
        'operator_detected_at',
        'last_lora_rssi',
        'last_gateway_id',
        'hour_meter',
        'last_maintenance_hour',
        'maintenance_interval_hour',
        'last_telemetry_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'fuel_level' => 'float',
            'fuel_capacity' => 'float',
            'seat_weight_kg' => 'float',
            'operator_detected' => 'boolean',
            'vision_confidence' => 'float',
            'operator_detected_at' => 'datetime',
            'last_lora_rssi' => 'integer',
            'hour_meter' => 'integer',
            'last_maintenance_hour' => 'integer',
            'maintenance_interval_hour' => 'integer',
            'last_telemetry_at' => 'datetime',
        ];
    }

    public function fuelReadings(): HasMany
    {
        return $this->hasMany(FuelReading::class);
    }

    public function fuelAlerts(): HasMany
    {
        return $this->hasMany(FuelAlert::class);
    }

    public function operatorDetections(): HasMany
    {
        return $this->hasMany(OperatorDetection::class);
    }

    public function scopePackage(Builder $query, string $package): void
    {
        $query->where('package', strtoupper($package));
    }

    protected function isPro(): Attribute
    {
        return Attribute::get(fn () => strtoupper((string) $this->package) === 'PRO');
    }

    protected function fuelPercent(): Attribute
    {
        return Attribute::get(
            fn () => $this->fuel_capacity > 0
                ? round(($this->fuel_level / $this->fuel_capacity) * 100, 1)
                : 0
        );
    }

    protected function operatorStatus(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->operator_detected) {
            true => 'present',
            false => 'absent',
            null => 'unknown',
        });
    }

    protected function operatorAgreementLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->operator_agreement) {
            'both' => 'Kedua sensor',
            'conflict' => 'Konflik sensor',
            'seat_only' => 'Kursi saja',
            'vision_only' => 'Kamera saja',
            default => 'Tanpa data',
        });
    }

    protected function maintenanceUsedHours(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->hour_meter - $this->last_maintenance_hour));
    }

    protected function maintenanceRemainingHours(): Attribute
    {
        return Attribute::get(fn () => $this->maintenance_interval_hour - $this->maintenance_used_hours);
    }

    protected function maintenanceProgress(): Attribute
    {
        return Attribute::get(
            fn () => min(100, round(($this->maintenance_used_hours / max(1, $this->maintenance_interval_hour)) * 100, 1))
        );
    }

    protected function maintenanceStatus(): Attribute
    {
        return Attribute::get(function (): string {
            return match (true) {
                $this->maintenance_remaining_hours <= 0 => 'overdue',
                $this->maintenance_remaining_hours <= 100 => 'soon',
                default => 'safe',
            };
        });
    }
}
