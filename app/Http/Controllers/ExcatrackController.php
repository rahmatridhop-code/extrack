<?php

namespace App\Http\Controllers;

use App\Models\Excavator;
use App\Models\FuelAlert;
use App\Models\FuelReading;
use App\Models\OperatorDetection;
use App\Support\ExcatrackDemoData;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcatrackController extends Controller
{
    /** Ambang deteksi pencurian BBM (liter). */
    private const THEFT_THRESHOLD_LITERS = 5.0;

    /** Jumlah penurunan saat tombol demo ditekan (liter). */
    private const SIMULATION_DROP_LITERS = 25.0;

    /** Berat minimum di kursi operator untuk dianggap ada orang (kg). */
    private const SEAT_WEIGHT_THRESHOLD_KG = 30.0;

    /** Confidence minimum YOLO untuk dianggap operator terdeteksi. */
    private const VISION_CONFIDENCE_THRESHOLD = 0.5;

    /** Jeda minimum pembuatan alert operator hilang (menit). */
    private const OPERATOR_ALERT_COOLDOWN_MINUTES = 30;

    public function dashboard(Request $request)
    {
        $package = $this->normalizePackage($request->query('package'));

        $excavators = Excavator::query()
            ->when($package !== 'ALL', fn (Builder $q) => $q->where('package', $package))
            ->with(['fuelAlerts' => fn ($q) => $q->open()->latest('detected_at')])
            ->orderBy('unit_code')
            ->get();

        $allExcavators = Excavator::orderBy('unit_code')->get();

        $alertsQuery = FuelAlert::query()
            ->open()
            ->with('excavator')
            ->latest('detected_at');

        if ($package !== 'ALL') {
            $alertsQuery->whereHas('excavator', fn (Builder $q) => $q->where('package', $package));
        }

        $openAlerts = $alertsQuery->get();

        $stats = [
            'total' => $allExcavators->count(),
            'pro' => $allExcavators->where('package', 'PRO')->count(),
            'lite' => $allExcavators->where('package', 'LITE')->count(),
            'online' => $allExcavators->where('status', 'ON')->count(),
            'operator_active' => $allExcavators->filter(fn (Excavator $e) => $e->status === 'ON' && $e->operator_detected === true)->count(),
            'operator_missing' => $allExcavators->filter(fn (Excavator $e) => $e->status === 'ON' && $e->operator_detected === false)->count(),
            'open_alerts' => FuelAlert::open()->count(),
            'low_fuel' => $allExcavators->filter(fn (Excavator $e) => $e->fuel_percent < 20)->count(),
            'maintenance_due' => $allExcavators->filter(fn (Excavator $e) => $e->maintenance_remaining_hours <= 100)->count(),
        ];

        $chartData = $this->buildFuelChart($excavators);

        $mapData = $this->buildMapData($excavators);

        return view('dashboard', compact(
            'package',
            'excavators',
            'openAlerts',
            'stats',
            'chartData',
            'mapData'
        ));
    }

    /**
     * Data posisi armada untuk peta (dipakai dashboard dan endpoint live).
     */
    private function buildMapData($excavators): array
    {
        return $excavators->map(fn (Excavator $e) => [
            'unit_code' => $e->unit_code,
            'name' => $e->name,
            'area' => $e->area,
            'package' => $e->package,
            'status' => $e->status,
            'operator_detected' => $e->operator_detected,
            'operator_status' => $e->operator_status,
            'operator_agreement' => $e->operator_agreement,
            'operator_agreement_label' => $e->operator_agreement_label,
            'seat_weight_kg' => $e->seat_weight_kg,
            'vision_confidence' => $e->vision_confidence,
            'operator_detected_at' => $e->operator_detected_at?->toIso8601String(),
            'last_lora_rssi' => $e->last_lora_rssi,
            'last_gateway_id' => $e->last_gateway_id,
            'fuel_level' => $e->fuel_level,
            'fuel_capacity' => $e->fuel_capacity,
            'fuel_percent' => $e->fuel_percent,
            'hour_meter' => $e->hour_meter,
            'maintenance_remaining' => $e->maintenance_remaining_hours,
            'latitude' => $e->latitude,
            'longitude' => $e->longitude,
            'has_alert' => $e->fuelAlerts->isNotEmpty(),
        ])->values()->all();
    }

    /**
     * Endpoint ringan untuk menyegarkan marker peta tanpa reload halaman.
     *
     * GET /api/fleet?package=ALL
     */
    public function fleet(Request $request): JsonResponse
    {
        $package = $this->normalizePackage($request->query('package'));

        $excavators = Excavator::query()
            ->when($package !== 'ALL', fn (Builder $q) => $q->where('package', $package))
            ->with(['fuelAlerts' => fn ($q) => $q->open()->latest('detected_at')])
            ->orderBy('unit_code')
            ->get();

        return response()->json([
            'fleet' => $this->buildMapData($excavators),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Endpoint ESP32 / GPS / sensor BBM.
     *
     * POST /api/telemetry
     */
    public function telemetry(Request $request): JsonResponse
    {
        $this->authorizeGateway($request);

        // Beberapa perangkat GPS mengirim lat/lng (atau lon), bukan latitude/longitude.
        $payload = $request->all();

        if (! array_key_exists('latitude', $payload) && array_key_exists('lat', $payload)) {
            $payload['latitude'] = $payload['lat'];
        }

        if (! array_key_exists('longitude', $payload) && array_key_exists('lng', $payload)) {
            $payload['longitude'] = $payload['lng'];
        }

        if (! array_key_exists('longitude', $payload) && array_key_exists('lon', $payload)) {
            $payload['longitude'] = $payload['lon'];
        }

        $validated = Validator::make($payload, [
            'unit_code' => ['required_without:excavator_id', 'string', 'exists:excavators,unit_code'],
            'excavator_id' => ['required_without:unit_code', 'integer', 'exists:excavators,id'],
            'status' => ['required', 'in:ON,OFF,IDLE'],
            'fuel_level' => ['required', 'numeric', 'min:0'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'hour_meter' => ['nullable', 'integer', 'min:0'],
            'recorded_at' => ['nullable', 'date'],
            'seat_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'operator_detected' => ['nullable', 'boolean'],
            'vision_confidence' => ['nullable', 'numeric', 'between:0,1'],
            'lora' => ['nullable', 'array'],
            'lora.rssi' => ['nullable', 'integer', 'between:-150,0'],
            'lora.snr' => ['nullable', 'numeric', 'between:-20,20'],
            'lora.gateway_id' => ['nullable', 'string', 'max:64'],
        ], [
            'unit_code.required_without' => 'Kode unit wajib dikirim.',
            'excavator_id.required_without' => 'ID ekskavator wajib dikirim.',
            'status.in' => 'Status harus ON, OFF, atau IDLE.',
            'fuel_level.min' => 'Level BBM tidak boleh negatif.',
        ])->validate();

        $excavator = isset($validated['excavator_id'])
            ? Excavator::findOrFail($validated['excavator_id'])
            : Excavator::where('unit_code', $validated['unit_code'])->firstOrFail();

        $recordedAt = isset($validated['recorded_at'])
            ? Carbon::parse($validated['recorded_at'])
            : now();

        $fuelLevel = round(
            min((float) $validated['fuel_level'], (float) $excavator->fuel_capacity),
            2
        );

        $operator = $this->resolveOperatorState($validated);
        $lora = $validated['lora'] ?? [];

        return DB::transaction(function () use ($validated, $excavator, $recordedAt, $fuelLevel, $operator, $lora): JsonResponse {
            $lastReading = $excavator->fuelReadings()
                ->where('recorded_at', '<=', $recordedAt)
                ->latest('recorded_at')
                ->first();

            $previousFuel = $lastReading
                ? (float) $lastReading->fuel_level
                : (float) $excavator->fuel_level;

            $drop = round($previousFuel - $fuelLevel, 2);

            $excavator->update([
                'status' => $validated['status'],
                'fuel_level' => $fuelLevel,
                'latitude' => $validated['latitude'] ?? $excavator->latitude,
                'longitude' => $validated['longitude'] ?? $excavator->longitude,
                'hour_meter' => $validated['hour_meter'] ?? $excavator->hour_meter,
                'seat_weight_kg' => $operator['seat_weight'] ?? $excavator->seat_weight_kg,
                'operator_detected' => $operator['present'] ?? $excavator->operator_detected,
                'operator_agreement' => $operator['has_data'] ? $operator['agreement'] : $excavator->operator_agreement,
                'vision_confidence' => $operator['confidence'] ?? $excavator->vision_confidence,
                'operator_detected_at' => $operator['has_data'] ? $recordedAt : $excavator->operator_detected_at,
                'last_lora_rssi' => $lora['rssi'] ?? $excavator->last_lora_rssi,
                'last_gateway_id' => $lora['gateway_id'] ?? $excavator->last_gateway_id,
                'last_telemetry_at' => $recordedAt,
            ]);

            $reading = $excavator->fuelReadings()->create([
                'fuel_level' => $fuelLevel,
                'status' => $validated['status'],
                'latitude' => $excavator->latitude,
                'longitude' => $excavator->longitude,
                'hour_meter' => $excavator->hour_meter,
                'recorded_at' => $recordedAt,
            ]);

            $detection = null;

            if ($operator['has_data']) {
                $detection = $excavator->operatorDetections()->create([
                    'seat_weight_kg' => $operator['seat_weight'],
                    'vision_detected' => $operator['vision_detected'],
                    'vision_confidence' => $operator['confidence'],
                    'operator_present' => $operator['present'],
                    'sensor_agreement' => $operator['agreement'],
                    'lora_rssi' => $lora['rssi'] ?? null,
                    'lora_snr' => $lora['snr'] ?? null,
                    'gateway_id' => $lora['gateway_id'] ?? null,
                    'recorded_at' => $recordedAt,
                ]);
            }

            $alert = null;
            $operatorAlert = null;

            if ($validated['status'] === 'OFF' && $drop > self::THEFT_THRESHOLD_LITERS) {
                $alert = $excavator->fuelAlerts()->create([
                    'alert_type' => 'FUEL_THEFT',
                    'severity' => 'critical',
                    'status' => 'open',
                    'fuel_before' => $previousFuel,
                    'fuel_after' => $fuelLevel,
                    'drop_liters' => $drop,
                    'engine_status' => 'OFF',
                    'latitude' => $excavator->latitude,
                    'longitude' => $excavator->longitude,
                    'detected_at' => $recordedAt,
                    'notes' => sprintf(
                        'BBM turun %.2f L saat mesin OFF (ambang batas %.2f L).',
                        $drop,
                        self::THEFT_THRESHOLD_LITERS
                    ),
                ]);
            }

            if ($validated['status'] === 'ON'
                && $operator['present'] === false
                && in_array($operator['agreement'], ['both', 'conflict'], true)
                && ! $excavator->fuelAlerts()
                    ->where('alert_type', 'OPERATOR_MISSING')
                    ->where('status', 'open')
                    ->where('detected_at', '>=', now()->subMinutes(self::OPERATOR_ALERT_COOLDOWN_MINUTES))
                    ->exists()
            ) {
                $seatLabel = $operator['seat_weight'] === null
                    ? 'tidak ada'
                    : number_format((float) $operator['seat_weight'], 1).' kg';

                $visionLabel = $operator['vision_detected'] === null
                    ? 'tidak ada'
                    : ($operator['vision_detected'] ? 'Ya' : 'Tidak')
                        .' ('.number_format((float) ($operator['confidence'] ?? 0), 2).')';

                $operatorAlert = $excavator->fuelAlerts()->create([
                    'alert_type' => 'OPERATOR_MISSING',
                    'severity' => 'critical',
                    'status' => 'open',
                    'fuel_before' => $fuelLevel,
                    'fuel_after' => $fuelLevel,
                    'drop_liters' => 0,
                    'engine_status' => 'ON',
                    'latitude' => $excavator->latitude,
                    'longitude' => $excavator->longitude,
                    'detected_at' => $recordedAt,
                    'notes' => sprintf(
                        'Mesin ON tanpa operator. Berat kursi: %s · YOLO: %s · fusi sensor: %s.',
                        $seatLabel,
                        $visionLabel,
                        $operator['agreement']
                    ),
                ]);
            }

            return response()->json([
                'success' => true,
                'unit_code' => $excavator->unit_code,
                'status' => $excavator->status,
                'fuel_before' => $previousFuel,
                'fuel_after' => $fuelLevel,
                'drop_liters' => $drop,
                'theft_detected' => $alert !== null,
                'alert_id' => $alert?->id,
                'operator_present' => $operator['present'],
                'operator_agreement' => $operator['agreement'],
                'operator_missing_detected' => $operatorAlert !== null,
                'operator_alert_id' => $operatorAlert?->id,
                'detection_id' => $detection?->id,
                'reading_id' => $reading->id,
                'recorded_at' => $recordedAt->toISOString(),
            ], ($alert || $operatorAlert) ? 201 : 200);
        });
    }

    /**
     * Tombol demo: turunkan BBM 25 L dan nyatakan mesin OFF.
     */
    public function simulateTheft(Request $request, Excavator $excavator)
    {
        DB::transaction(function () use ($excavator): void {
            $before = (float) $excavator->fuel_level;
            $after = round(max(0, $before - self::SIMULATION_DROP_LITERS), 2);
            $drop = round($before - $after, 2);
            $now = now();

            $excavator->update([
                'status' => 'OFF',
                'fuel_level' => $after,
                'last_telemetry_at' => $now,
            ]);

            $excavator->fuelReadings()->create([
                'fuel_level' => $after,
                'status' => 'OFF',
                'latitude' => $excavator->latitude,
                'longitude' => $excavator->longitude,
                'hour_meter' => $excavator->hour_meter,
                'recorded_at' => $now,
            ]);

            $excavator->fuelAlerts()->create([
                'alert_type' => 'FUEL_THEFT',
                'severity' => 'critical',
                'status' => 'open',
                'fuel_before' => $before,
                'fuel_after' => $after,
                'drop_liters' => $drop,
                'engine_status' => 'OFF',
                'latitude' => $excavator->latitude,
                'longitude' => $excavator->longitude,
                'detected_at' => $now,
                'notes' => 'Simulasi pencurian BBM (-25 L) dari tombol dashboard.',
            ]);
        });

        return $this->redirectWithFilter($request, "Simulasi pencurian BBM pada {$excavator->unit_code} berhasil. Alert darurat aktif.");
    }

    /**
     * Kembalikan data demo ke kondisi awal.
     */
    public function resetDemo(Request $request)
    {
        DB::transaction(function (): void {
            FuelAlert::query()->delete();
            FuelReading::query()->delete();
            OperatorDetection::query()->delete();

            foreach (ExcatrackDemoData::units() as $unit) {
                Excavator::updateOrCreate(['unit_code' => $unit['unit_code']], $unit);
            }

            foreach (ExcatrackDemoData::baselineReadings() as $reading) {
                $excavator = Excavator::where('unit_code', $reading['unit_code'])->firstOrFail();

                $excavator->fuelReadings()->create([
                    'fuel_level' => $reading['fuel_level'],
                    'status' => $reading['status'],
                    'latitude' => $excavator->latitude,
                    'longitude' => $excavator->longitude,
                    'hour_meter' => $reading['hour_meter'],
                    'recorded_at' => $reading['recorded_at'],
                ]);
            }

            foreach (ExcatrackDemoData::operatorDetections() as $detection) {
                $excavator = Excavator::where('unit_code', $detection['unit_code'])->firstOrFail();
                unset($detection['unit_code']);

                $excavator->operatorDetections()->create($detection);
            }
        });

        return $this->redirectWithFilter($request, 'Data demo EXCATRACK berhasil direset ke kondisi awal.');
    }

    /**
     * Unduh laporan armada dalam format CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $package = $this->normalizePackage($request->query('package'));

        $excavators = Excavator::query()
            ->when($package !== 'ALL', fn (Builder $q) => $q->where('package', $package))
            ->withCount(['fuelAlerts as open_alerts_count' => fn ($q) => $q->where('status', 'open')])
            ->orderBy('unit_code')
            ->get();

        $fileName = 'excatrack-laporan-'.strtolower($package).'-'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($excavators): void {
            $handle = fopen('php://output', 'w');

            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Unit', 'Nama Unit', 'Area', 'Paket', 'Status Mesin',
                'Berat Kursi (kg)', 'Operator (YOLO)', 'Confidence', 'Fusi Sensor',
                'BBM (L)', 'Kapasitas (L)', 'BBM (%)', 'Latitude', 'Longitude',
                'Hour Meter', 'Service Terakhir', 'Interval Service', 'Sisa Jam Service',
                'Status Maintenance', 'Alert Aktif', 'Update Terakhir',
            ]);

            foreach ($excavators as $excavator) {
                fputcsv($handle, [
                    $excavator->unit_code,
                    $excavator->name,
                    $excavator->area,
                    $excavator->package,
                    $excavator->status,
                    $excavator->seat_weight_kg ?? '-',
                    $excavator->operator_detected === null ? '-' : ($excavator->operator_detected ? 'Terdeteksi' : 'Tidak'),
                    $excavator->vision_confidence ?? '-',
                    $excavator->operator_status,
                    $excavator->fuel_level,
                    $excavator->fuel_capacity,
                    $excavator->fuel_percent,
                    $excavator->latitude,
                    $excavator->longitude,
                    $excavator->hour_meter,
                    $excavator->last_maintenance_hour,
                    $excavator->maintenance_interval_hour,
                    $excavator->maintenance_remaining_hours,
                    strtoupper($excavator->maintenance_status),
                    $excavator->open_alerts_count,
                    $excavator->last_telemetry_at?->format('Y-m-d H:i:s') ?? '-',
                ]);
            }

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Riwayat hasil fusi sensor kursi + YOLO untuk keperluan demo/audit.
     *
     * GET /api/operator-detections?unit_code=EXC-001&limit=20
     */
    public function operatorHistory(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'unit_code' => ['nullable', 'string', 'exists:excavators,unit_code'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $query = OperatorDetection::query()
            ->with('excavator:id,unit_code')
            ->latest('recorded_at');

        if ($request->filled('unit_code')) {
            $excavator = Excavator::where('unit_code', $request->string('unit_code'))->firstOrFail();
            $query->where('excavator_id', $excavator->id);
        }

        return response()->json([
            'detections' => $query->limit((int) ($request->integer('limit') ?: 20))->get(),
        ]);
    }

    /**
     * Gateway LoRa wajib mengirim token bila LORA_GATEWAY_TOKEN diisi.
     */
    private function authorizeGateway(Request $request): void
    {
        $token = config('services.lora_gateway.token');

        if (! is_string($token) || $token === '') {
            return;
        }

        $provided = (string) $request->header('X-Gateway-Token', '');

        if (! hash_equals($token, $provided)) {
            abort(response()->json([
                'success' => false,
                'message' => 'Token gateway LoRa tidak valid.',
            ], 401));
        }
    }

    /**
     * Gabungkan berat kursi dan deteksi YOLO menjadi satu status operator.
     */
    private function resolveOperatorState(array $validated): array
    {
        $hasSeat = array_key_exists('seat_weight_kg', $validated) && $validated['seat_weight_kg'] !== null;
        $hasVision = array_key_exists('operator_detected', $validated) && $validated['operator_detected'] !== null;

        $seatWeight = $hasSeat ? round((float) $validated['seat_weight_kg'], 2) : null;
        $visionDetected = $hasVision ? (bool) $validated['operator_detected'] : null;
        $confidence = array_key_exists('vision_confidence', $validated) && $validated['vision_confidence'] !== null
            ? round((float) $validated['vision_confidence'], 4)
            : null;

        $seatOk = $hasSeat && $seatWeight >= self::SEAT_WEIGHT_THRESHOLD_KG;
        $visionOk = $hasVision
            && $visionDetected
            && ($confidence === null || $confidence >= self::VISION_CONFIDENCE_THRESHOLD);

        if ($hasSeat && $hasVision) {
            $agreement = $seatOk === $visionOk ? 'both' : 'conflict';
            $present = $seatOk && $visionOk;
        } elseif ($hasSeat) {
            $agreement = 'seat_only';
            $present = $seatOk;
        } elseif ($hasVision) {
            $agreement = 'vision_only';
            $present = $visionOk;
        } else {
            $agreement = 'none';
            $present = null;
        }

        return [
            'seat_weight' => $seatWeight,
            'vision_detected' => $visionDetected,
            'confidence' => $confidence,
            'present' => $present,
            'agreement' => $agreement,
            'has_data' => $hasSeat || $hasVision,
        ];
    }

    private function normalizePackage(mixed $value): string
    {
        $package = strtoupper((string) $value);

        return in_array($package, ['PRO', 'LITE'], true) ? $package : 'ALL';
    }

    private function redirectWithFilter(Request $request, string $message)
    {
        $package = $this->normalizePackage($request->input('package'));

        return redirect()->route('dashboard', $package === 'ALL' ? [] : ['package' => $package])
            ->with('success', $message);
    }

    private function buildFuelChart($excavators): array
    {
        $ids = $excavators->pluck('id');

        if ($ids->isEmpty()) {
            return ['labels' => [], 'datasets' => []];
        }

        $readings = FuelReading::query()
            ->whereIn('excavator_id', $ids)
            ->where('recorded_at', '>=', now()->subHours(12))
            ->orderBy('recorded_at')
            ->get()
            ->groupBy(fn (FuelReading $r) => $r->recorded_at->copy()->startOfHour()->format('Y-m-d H:00'));

        $keys = [];
        $labels = [];

        for ($hour = 11; $hour >= 0; $hour--) {
            $time = now()->subHours($hour)->startOfHour();
            $keys[] = $time->format('Y-m-d H:00');
            $labels[] = $time->format('H:00');
        }

        $colors = ['#38bdf8', '#a78bfa', '#34d399', '#fbbf24', '#fb7185'];

        $datasets = $excavators->map(function (Excavator $excavator, int $index) use ($readings, $keys, $colors): array {
            $data = [];

            foreach ($keys as $key) {
                $reading = $readings->get($key)?->firstWhere('excavator_id', $excavator->id);
                $data[] = $reading ? (float) $reading->fuel_level : null;
            }

            $color = $colors[$index % count($colors)];

            return [
                'label' => $excavator->unit_code,
                'data' => $data,
                'borderColor' => $color,
                'backgroundColor' => $color,
                'pointBackgroundColor' => $color,
                'borderWidth' => 2,
                'pointRadius' => 2,
                'tension' => 0.35,
                'spanGaps' => true,
            ];
        })->values()->all();

        return ['labels' => $labels, 'datasets' => $datasets];
    }
}
