<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperatorDetection extends Model
{
    use HasFactory;

    protected $table = 'operator_detections';

    protected $fillable = [
        'excavator_id',
        'seat_weight_kg',
        'vision_detected',
        'vision_confidence',
        'operator_present',
        'sensor_agreement',
        'lora_rssi',
        'lora_snr',
        'gateway_id',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'seat_weight_kg' => 'float',
            'vision_detected' => 'boolean',
            'vision_confidence' => 'float',
            'operator_present' => 'boolean',
            'lora_rssi' => 'integer',
            'lora_snr' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    public function excavator(): BelongsTo
    {
        return $this->belongsTo(Excavator::class);
    }
}
