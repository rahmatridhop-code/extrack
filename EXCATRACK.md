# EXCATRACK

Sistem monitoring ekskavator berbasis web menggunakan Laravel 12 + MySQL `excatrack`.

## Fitur

- Dashboard Tailwind CSS dengan peta Leaflet (5 titik area industri Batam).
- Sidebar navigasi responsif dengan tombol ☰ (menu, filter paket, aksi, dan dokumentasi API).
- Tema **Liquid Glass**: panel transparan ber-blur, highlight kaca, dan aura background animasi.
- Grafik Chart.js untuk riwayat level BBM 12 jam terakhir.
- Filter paket `ALL` / `PRO` / `LITE`.
- Deteksi pencurian BBM otomatis: `status = OFF` **dan** penurunan BBM `> 5 liter`.
- Tombol demo **Simulasi -25 L** per unit dan **Reset** data.
- Banner alert darurat untuk alert aktif.
- Tabel status armada + jadwal preventive maintenance (hour meter).
- Export laporan CSV.
- Endpoint telemetri ESP32/GPS/sensor BBM: `POST /api/telemetry`.

## Instalasi

```bash
cd C:\xampp\htdocs\extrack

# Nyalakan Apache + MySQL lewat XAMPP, lalu pastikan database tersedia:
# mysql -u root -e "CREATE DATABASE IF NOT EXISTS excatrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

composer install
npm install
npm run build

php artisan migrate:fresh --seed --force
php artisan serve
```

Buka `http://127.0.0.1:8000` atau `http://localhost/extrack/public`.

## Data demo

| Unit | Area | Paket | Status awal | BBM awal |
|---|---|---|---|---|
| EXC-001 | Batu Ampar | PRO | ON | 148.5 L |
| EXC-002 | Kabil | LITE | OFF | 96.0 L |
| EXC-003 | Sekupang | PRO | ON | 172.3 L |
| EXC-004 | Sagulung | LITE | IDLE | 118.0 L |
| EXC-005 | Batam Center | PRO | ON | 61.5 L |

Tabel `fuel_readings` (tambahan) menyimpan riwayat pembacaan sebagai sumber grafik. Tabel `fuel_alerts` menyimpan alert pencurian BBM.

## Format telemetri

```http
POST /api/telemetry
Content-Type: application/json
```

```json
{
  "unit_code": "EXC-001",
  "status": "OFF",
  "fuel_level": 120.5,
  "latitude": 1.1752,
  "longitude": 103.9915,
  "hour_meter": 12450,
  "recorded_at": "2026-11-20 09:30:00"
}
```

Alternatif: gunakan `excavator_id` sebagai pengganti `unit_code`. Untuk koordinat, `lat` + `lng` (atau `lon`) juga diterima sebagai alias `latitude` + `longitude`.

Respons saat pencurian terdeteksi (HTTP `201`):

```json
{
  "success": true,
  "unit_code": "EXC-001",
  "fuel_before": 148.5,
  "fuel_after": 120.5,
  "drop_liters": 28,
  "theft_detected": true,
  "alert_id": 1
}
```

## Rute penting

| Method | URL | Fungsi |
|---|---|---|
| GET | `/` | Dashboard |
| GET | `/?package=PRO` | Filter paket PRO |
| GET | `/api/fleet?package=ALL` | Posisi armada terbaru untuk refresh marker peta (tiap 10 detik) |
| POST | `/api/telemetry` | Terima data ESP32 |
| POST | `/excatrack/simulasi-pencurian/{id}` | Simulasi kehilangan 25 L |
| POST | `/excatrack/reset` | Reset data demo |
| GET | `/excatrack/export?package=ALL` | Unduh CSV |

> Peta Leaflet, Chart.js, dan tile OpenStreetMap dimuat dari CDN, jadi memerlukan koneksi internet saat membuka dashboard.
