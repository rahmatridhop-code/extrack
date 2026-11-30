<?php

namespace Database\Seeders;

use App\Models\Excavator;
use App\Models\FuelAlert;
use App\Support\ExcatrackDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FuelAlertSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        FuelAlert::query()->delete();

        foreach (ExcatrackDemoData::sampleAlerts() as $item) {
            $excavator = Excavator::where('unit_code', $item['unit_code'])->firstOrFail();

            $excavator->fuelAlerts()->create([
                'alert_type' => $item['alert_type'],
                'severity' => $item['severity'],
                'status' => $item['status'],
                'fuel_before' => $item['fuel_before'],
                'fuel_after' => $item['fuel_after'],
                'drop_liters' => $item['drop_liters'],
                'engine_status' => $item['engine_status'],
                'latitude' => $excavator->latitude,
                'longitude' => $excavator->longitude,
                'detected_at' => now()->subHours($item['hours_ago']),
                'resolved_at' => isset($item['resolved_hours_ago'])
                    ? now()->subHours($item['resolved_hours_ago'])
                    : null,
                'notes' => $item['notes'],
            ]);
        }
    }
}
