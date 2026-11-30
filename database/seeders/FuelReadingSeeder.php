<?php

namespace Database\Seeders;

use App\Models\Excavator;
use App\Models\FuelReading;
use App\Support\ExcatrackDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FuelReadingSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        FuelReading::query()->delete();

        foreach (ExcatrackDemoData::baselineReadings() as $reading) {
            $excavator = Excavator::where('unit_code', $reading['unit_code'])->firstOrFail();

            $excavator->fuelReadings()->create([
                'fuel_level' => $reading['fuel_level'],
                'status' => $reading['status'],
                'hour_meter' => $reading['hour_meter'],
                'recorded_at' => $reading['recorded_at'],
                'latitude' => $excavator->latitude,
                'longitude' => $excavator->longitude,
            ]);
        }
    }
}
