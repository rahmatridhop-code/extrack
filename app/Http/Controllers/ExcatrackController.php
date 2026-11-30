<?php

namespace App\Http\Controllers;

use App\Models\Excavator;
use App\Models\FuelAlert;
use App\Models\FuelReading;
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

        return DB::transaction(function () use ($validated, $excavator, $recordedAt, $fuelLevel): JsonResponse {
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

            $alert = null;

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

            return response()->json([
                'success' => true,
                'unit_code' => $excavator->unit_code,
                'status' => $excavator->status,
                'fuel_before' => $previousFuel,
                'fuel_after' => $fuelLevel,
                'drop_liters' => $drop,
                'theft_detected' => $alert !== null,
                'alert_id' => $alert?->id,
                'reading_id' => $reading->id,
                'recorded_at' => $recordedAt->toISOString(),
            ], $alert ? 201 : 200);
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
