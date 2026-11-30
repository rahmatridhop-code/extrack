<?php

namespace Database\Seeders;

use App\Models\Excavator;
use App\Support\ExcatrackDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ExcavatorSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach (ExcatrackDemoData::units() as $unit) {
            Excavator::updateOrCreate(
                ['unit_code' => $unit['unit_code']],
                $unit
            );
        }
    }
}
