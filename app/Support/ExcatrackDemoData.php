<?php

namespace App\Support;

class ExcatrackDemoData
{
    /**
     * Data 5 unit ekskavator di area industri Batam.
     */
    public static function units(): array
    {
        return [
            [
                'unit_code' => 'EXC-001',
                'name' => 'Komatsu PC200-8',
                'model' => 'PC200-8',
                'area' => 'Batu Ampar',
                'latitude' => 1.1752,
                'longitude' => 103.9915,
                'package' => 'PRO',
                'status' => 'ON',
                'fuel_level' => 148.50,
                'fuel_capacity' => 200.00,
                'hour_meter' => 12450,
                'last_maintenance_hour' => 12000,
                'maintenance_interval_hour' => 500,
                'seat_weight_kg' => 78.40,
                'operator_detected' => true,
                'operator_agreement' => 'both',
                'vision_confidence' => 0.9100,
                'operator_detected_at' => now(),
                'last_lora_rssi' => -87,
                'last_gateway_id' => 'GW-BATAM-01',
                'last_telemetry_at' => now(),
            ],
            [
                'unit_code' => 'EXC-002',
                'name' => 'Hitachi ZX200',
                'model' => 'ZX200',
                'area' => 'Kabil',
                'latitude' => 1.11737,
                'longitude' => 104.13739,
                'package' => 'LITE',
                'status' => 'OFF',
                'fuel_level' => 96.00,
                'fuel_capacity' => 200.00,
                'hour_meter' => 9800,
                'last_maintenance_hour' => 9500,
                'maintenance_interval_hour' => 500,
                'seat_weight_kg' => 0.00,
                'operator_detected' => false,
                'operator_agreement' => 'both',
                'vision_confidence' => 0.0200,
                'operator_detected_at' => now(),
                'last_lora_rssi' => -102,
                'last_gateway_id' => 'GW-BATAM-01',
                'last_telemetry_at' => now(),
            ],
            [
                'unit_code' => 'EXC-003',
                'name' => 'Caterpillar 320D',
                'model' => '320D',
                'area' => 'Sekupang',
                'latitude' => 1.1168,
                'longitude' => 103.9286,
                'package' => 'PRO',
                'status' => 'ON',
                'fuel_level' => 172.30,
                'fuel_capacity' => 220.00,
                'hour_meter' => 15720,
                'last_maintenance_hour' => 15250,
                'maintenance_interval_hour' => 500,
                'seat_weight_kg' => 82.10,
                'operator_detected' => true,
                'operator_agreement' => 'both',
                'vision_confidence' => 0.8800,
                'operator_detected_at' => now(),
                'last_lora_rssi' => -91,
                'last_gateway_id' => 'GW-BATAM-02',
                'last_telemetry_at' => now(),
            ],
            [
                'unit_code' => 'EXC-004',
                'name' => 'Volvo EC210',
                'model' => 'EC210',
                'area' => 'Sagulung',
                'latitude' => 1.0118,
                'longitude' => 103.9442,
                'package' => 'LITE',
                'status' => 'IDLE',
                'fuel_level' => 118.00,
                'fuel_capacity' => 200.00,
                'hour_meter' => 7420,
                'last_maintenance_hour' => 7000,
                'maintenance_interval_hour' => 500,
                'seat_weight_kg' => 12.50,
                'operator_detected' => false,
                'operator_agreement' => 'both',
                'vision_confidence' => 0.1200,
                'operator_detected_at' => now(),
                'last_lora_rssi' => -108,
                'last_gateway_id' => 'GW-BATAM-02',
                'last_telemetry_at' => now(),
            ],
            [
                'unit_code' => 'EXC-005',
                'name' => 'Komatsu PC300',
                'model' => 'PC300',
                'area' => 'Batam Center',
                'latitude' => 1.117469,
                'longitude' => 104.057411,
                'package' => 'PRO',
                'status' => 'ON',
                'fuel_level' => 61.50,
                'fuel_capacity' => 300.00,
                'hour_meter' => 20180,
                'last_maintenance_hour' => 19700,
                'maintenance_interval_hour' => 500,
                'seat_weight_kg' => 74.60,
                'operator_detected' => true,
                'operator_agreement' => 'both',
                'vision_confidence' => 0.7900,
                'operator_detected_at' => now(),
                'last_lora_rssi' => -95,
                'last_gateway_id' => 'GW-BATAM-01',
                'last_telemetry_at' => now(),
            ],
        ];
    }

    /**
     * Riwayat level BBM 12 jam terakhir untuk grafik Chart.js.
     */
    public static function baselineReadings(): array
    {
        $series = [
            'EXC-001' => [
                'fuel' => [154.0, 153.2, 152.8, 152.0, 151.5, 150.8, 150.0, 149.6, 149.0, 149.2, 148.8, 148.5],
                'statuses' => array_fill(0, 12, 'ON'),
                'hour_meter_start' => 12390,
                'hour_step' => 5,
            ],
            'EXC-002' => [
                'fuel' => [124.0, 123.5, 123.0, 122.8, 122.5, 122.0, 121.5, 121.0, 120.5, 96.0, 96.0, 96.0],
                'statuses' => ['ON', 'ON', 'ON', 'ON', 'ON', 'OFF', 'OFF', 'OFF', 'OFF', 'OFF', 'OFF', 'OFF'],
                'hour_meter_start' => 9800,
                'hour_step' => 0,
            ],
            'EXC-003' => [
                'fuel' => [181.0, 180.1, 179.4, 178.6, 177.9, 177.0, 176.2, 175.4, 174.7, 173.9, 173.1, 172.3],
                'statuses' => array_fill(0, 12, 'ON'),
                'hour_meter_start' => 15660,
                'hour_step' => 5,
            ],
            'EXC-004' => [
                'fuel' => [126.0, 125.4, 124.8, 124.0, 123.3, 122.6, 121.8, 121.0, 120.2, 119.5, 118.8, 118.0],
                'statuses' => ['ON', 'ON', 'ON', 'ON', 'IDLE', 'IDLE', 'IDLE', 'IDLE', 'IDLE', 'IDLE', 'IDLE', 'IDLE'],
                'hour_meter_start' => 7380,
                'hour_step' => 4,
            ],
            'EXC-005' => [
                'fuel' => [74.0, 73.2, 72.1, 70.8, 69.4, 68.0, 66.7, 65.3, 64.1, 63.2, 62.3, 61.5],
                'statuses' => array_fill(0, 12, 'ON'),
                'hour_meter_start' => 20120,
                'hour_step' => 5,
            ],
        ];

        $rows = [];

        foreach ($series as $unitCode => $config) {
            $total = count($config['fuel']);

            foreach ($config['fuel'] as $index => $fuelLevel) {
                $hoursAgo = $total - 1 - $index;

                $rows[] = [
                    'unit_code' => $unitCode,
                    'fuel_level' => $fuelLevel,
                    'status' => $config['statuses'][$index],
                    'hour_meter' => $config['hour_meter_start'] + ($index * $config['hour_step']),
                    'recorded_at' => now()->subHours($hoursAgo)->startOfHour()->addMinutes(5),
                ];
            }
        }

        return $rows;
    }

    /**
     * Riwayat singkat hasil fusi sensor kursi + kamera YOLO.
     */
    public static function operatorDetections(): array
    {
        $rows = [
            ['EXC-001', 78.40, true, 0.9100, true, 'both', -87, 9.2, 'GW-BATAM-01'],
            ['EXC-002', 0.00, false, 0.0200, false, 'both', -102, 6.1, 'GW-BATAM-01'],
            ['EXC-003', 82.10, true, 0.8800, true, 'both', -91, 8.4, 'GW-BATAM-02'],
            ['EXC-004', 12.50, false, 0.1200, false, 'both', -108, 4.7, 'GW-BATAM-02'],
            ['EXC-005', 74.60, true, 0.7900, true, 'both', -95, 7.6, 'GW-BATAM-01'],
        ];

        return array_map(static fn (array $row): array => [
            'unit_code' => $row[0],
            'seat_weight_kg' => $row[1],
            'vision_detected' => $row[2],
            'vision_confidence' => $row[3],
            'operator_present' => $row[4],
            'sensor_agreement' => $row[5],
            'lora_rssi' => $row[6],
            'lora_snr' => $row[7],
            'gateway_id' => $row[8],
            'recorded_at' => now()->subMinutes(5),
        ], $rows);
    }

    /**
     * Contoh alert untuk banner darurat & riwayat.
     */
    public static function sampleAlerts(): array
    {
        return [
            [
                'unit_code' => 'EXC-002',
                'alert_type' => 'FUEL_THEFT',
                'severity' => 'critical',
                'status' => 'open',
                'fuel_before' => 120.50,
                'fuel_after' => 96.00,
                'drop_liters' => 24.50,
                'engine_status' => 'OFF',
                'hours_ago' => 2,
                'notes' => 'BBM turun 24.5 L dalam kondisi mesin OFF - terdeteksi otomatis.',
            ],
            [
                'unit_code' => 'EXC-004',
                'alert_type' => 'FUEL_THEFT',
                'severity' => 'critical',
                'status' => 'resolved',
                'fuel_before' => 125.40,
                'fuel_after' => 118.00,
                'drop_liters' => 7.40,
                'engine_status' => 'OFF',
                'hours_ago' => 9,
                'resolved_hours_ago' => 8,
                'notes' => 'Alert lama sudah ditindaklanjuti tim lapangan.',
            ],
        ];
    }
}
