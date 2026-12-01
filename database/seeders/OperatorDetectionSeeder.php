<?php

namespace Database\Seeders;

use App\Models\Excavator;
use App\Models\OperatorDetection;
use App\Support\ExcatrackDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OperatorDetectionSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        OperatorDetection::query()->delete();

        foreach (ExcatrackDemoData::operatorDetections() as $detection) {
            $excavator = Excavator::where('unit_code', $detection['unit_code'])->firstOrFail();
            unset($detection['unit_code']);

            $excavator->operatorDetections()->create($detection);
        }
    }
}
