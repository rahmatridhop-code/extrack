# EXCATRACK

Sistem monitoring ekskavator berbasis web untuk memantau posisi, status operasional, dan level BBM secara **real-time**. Dibangun dengan **Laravel 12 + MySQL**, dashboard **Tailwind CSS**, peta **Leaflet**, dan grafik **Chart.js**.

> Dokumentasi lebih lengkap ada di [EXCATRACK.md](EXCATRACK.md).

## Fitur

- Dashboard responsif dengan peta Leaflet (5 titik area industri Batam).
- Sidebar navigasi dengan menu, filter paket, aksi, dan dokumentasi API.
- Tema **Liquid Glass**: panel transparan ber-blur, highlight kaca, dan aura background animasi.
- Grafik Chart.js untuk riwayat level BBM 12 jam terakhir.
- Filter paket `ALL` / `PRO` / `LITE`.
- Deteksi pencurian BBM otomatis: `status = OFF` **dan** penurunan BBM `> 5 liter`.
- Tombol demo **Simulasi -25 L** per unit dan **Reset** data.
- Banner alert darurat untuk alert aktif.
- Tabel status armada + jadwal preventive maintenance (hour meter).
- Export laporan CSV.
- Endpoint telemetri ESP32/GPS/sensor BBM: `POST /api/telemetry`.
- Node ESP32-S3 per ekskavator: load cell kursi + YOLOv8 deteksi operator + LoRa ke gateway.
- Fusi dua sensor (berat kursi ≥ 30 kg **dan** YOLO confidence ≥ 0.5) + alert `OPERATOR_MISSING`.

## Teknologi

| Komponen | Digunakan |
|---|---|
| Backend | Laravel 12, PHP 8.2+ |
| Database | MySQL (`excatrack`) |
| Frontend | Blade, Tailwind CSS, Vite |
| Visualisasi | Leaflet + OpenStreetMap, Chart.js |
| Build | npm / Vite |

## Instalasi

### 1. Buat database

Nyalakan **Apache** dan **MySQL** lewat XAMPP, lalu buat database:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS excatrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 2. Install dependency

```powershell
cd C:\xampp\htdocs\extrack
copy .env.example .env
composer install
npm install
npm run build
php artisan key:generate
```

Sesuaikan koneksi di `.env` jika perlu:

```dotenv
DB_DATABASE=excatrack
DB_USERNAME=root
DB_PASSWORD=
APP_URL=http://localhost/extrack/public
```

### 3. Isi data demo & jalankan

```bash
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

Tabel `fuel_readings` menyimpan riwayat pembacaan sebagai sumber grafik, sedangkan `fuel_alerts` menyimpan alert pencurian BBM.

## Rute penting

| Method | URL | Fungsi |
|---|---|---|
| GET | `/` | Dashboard |
| GET | `/excatrack` | Dashboard (alias) |
| GET | `/?package=PRO` | Filter paket PRO |
| GET | `/api/fleet?package=ALL` | Posisi armada terbaru untuk refresh marker peta |
| POST | `/api/telemetry` | Terima data ESP32 |
| POST | `/excatrack/simulasi-pencurian/{id}` | Simulasi kehilangan 25 L |
| POST | `/excatrack/reset` | Reset data demo |
| GET | `/excatrack/export?package=ALL` | Unduh laporan CSV |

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

Alternatif: gunakan `excavator_id` sebagai pengganti `unit_code`. Koordinat juga menerima alias `lat` + `lng` / `lon`.

Contoh respons saat pencurian terdeteksi (`201`):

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

## IoT: ESP32 + sensor kursi + YOLOv8 + LoRa

Arsitektur lengkap ada di [Dokumentasi arsitektur IoT](docs/ARSITEKTUR_IOT.md). Firmware node/gateway disimpan secara lokal dan belum dimasukkan ke repositori ini (fokus saat ini adalah web & backend).

Ringkasnya: setiap ekskavator memakai ESP32-S3 yang membaca **load cell kursi** dan kamera **YOLOv8**, lalu mengirim paket ringkas lewat **LoRa** ke gateway ESP32-WiFi. Gateway menerjemahkannya menjadi `POST /api/telemetry` dengan header `X-Gateway-Token`. Backend menggabungkan kedua sensor, menyimpan riwayat di `operator_detections`, dan membuat alert `OPERATOR_MISSING` bila mesin ON tanpa operator.

## Catatan

Peta Leaflet, Chart.js, dan tile OpenStreetMap dimuat dari CDN, jadi dashboard memerlukan koneksi internet saat dibuka.
