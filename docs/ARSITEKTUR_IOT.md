# Arsitektur IoT EXCATRACK — ESP32, Load Cell, YOLOv8, dan LoRa

Dokumen ini menjawab permintaan dosen: **alat di setiap ekskavator** yang memastikan operator benar-benar duduk, dengan dua sensor (timbangan kursi + kamera YOLOv8), mengirim data lewat **LoRa** ke website.

## 1. Rekomendasi solusi

| Kebutuhan | Rekomendasi | Alasan |
|---|---|---|
| Sensor timbang saat operator duduk | Load cell 50–100 kg + HX711 di bawah kursi | Murah, stabil, bisa dikalibrasi |
| Deteksi operator | YOLOv8-nano (int8 TFLite) di **ESP32-S3-EYE** | Tetap satu board, ada PSRAM & akselerasi vector |
| Konektivitas | LoRa 915 MHz node → gateway ESP32 WiFi | Jangkauan jauh, tidak bergantung WiFi di area tambang/industri |
| Penerimaan data | `POST /api/telemetry` di Laravel | Sudah ada, tinggal diperluas |
| Akurasi | **Fusi AND** berat kursi + confidence YOLO | Mengurangi false positive (tas di kursi / orang lewat) |

> **Keterbatasan yang perlu disampaikan ke dosen:** YOLOv8 pada ESP32-S3 hanya bisa model *nano* quantized (~160×160). Akurasi lebih rendah daripada YOLOv8 di PC. Jika dosen menuntut akurasi setara CCTV, jalankan YOLO di Raspberry Pi/Jetson lalu kirim hasilnya ke ESP32 via UART (ESP32 tetap mengirim LoRa). Keduanya didukung oleh format payload yang sama.

## 2. Alur data

```mermaid
flowchart LR
    A[Load cell kursi<br/>HX711] --> N[ESP32-S3 node<br/>di setiap ekskavator]
    B[Kamera OV2640<br/>YOLOv8-nano TFLM] --> N
    I[Ignisi / GPS / BBM<br/>opsional] --> N
    N -->|LoRa 915 MHz<br/>payload ringkas| G[Gateway ESP32<br/>LoRa + WiFi]
    G -->|HTTPS/HTTP POST<br/>X-Gateway-Token| W[Laravel /api/telemetry]
    W --> D[(MySQL<br/>operator_detections)]
    W --> UI[Dashboard Blade<br/>Leaflet + Chart.js]
    W --> AL[Alert OPERATOR_MISSING]
```

## 3. Komponen

### 3.1 Node (satu per ekskavator)
- ESP32-S3-EYE / ESP32-S3 + OV2640.
- HX711 + load cell di bawah bantal kursi.
- RFM95W/SX1276 (LoRa).
- Input opsional: pin ignisi untuk status `ON/OFF`, sensor BBM, GPS.
- Kirim tiap 5 detik (bisa diatur).

### 3.2 Gateway (satu per area/site)
- ESP32 DevKit + RFM95W + WiFi.
- Menerima paket LoRa, menambahkan `rssi`, `snr`, `gateway_id`, dan `recorded_at` dari NTP.
- Mengirim JSON lengkap ke Laravel.

### 3.3 Backend Laravel
- Endpoint lama `/api/telemetry` diperluas (backward compatible).
- Endpoint baru `GET /api/operator-detections` untuk riwayat/audit.
- Tabel baru `operator_detections`.
- Kolom baru di `excavators` untuk status operator terakhir.
- Alert baru: `OPERATOR_MISSING`.

## 4. Format data

### 4.1 LoRa (node → gateway)

```json
{"u":"EXC-001","s":"ON","f":148.5,"w":78.4,"d":1,"c":0.91,"t":0}
```

| Field | Tipe | Arti |
|---|---|---|
| `u` | string | `unit_code` |
| `s` | string | `ON` / `OFF` / `IDLE` |
| `f` | number | Level BBM (liter) |
| `w` | number | Berat kursi (kg) |
| `d` | 0/1 | YOLO mendeteksi `person` |
| `c` | number | Confidence YOLO 0–1 |
| `t` | number | Unix timestamp node; `0` → gateway mengisi |

### 4.2 HTTP (gateway → Laravel)

```http
POST /api/telemetry
Content-Type: application/json
X-Gateway-Token: <LORA_GATEWAY_TOKEN>
```

```json
{
  "unit_code": "EXC-001",
  "status": "ON",
  "fuel_level": 148.5,
  "latitude": 1.1752,
  "longitude": 103.9915,
  "hour_meter": 12450,
  "seat_weight_kg": 78.4,
  "operator_detected": true,
  "vision_confidence": 0.91,
  "recorded_at": "2026-12-01 09:30:00",
  "lora": {
    "rssi": -87,
    "snr": 9.2,
    "gateway_id": "GW-BATAM-01"
  }
}
```

Field lama (`unit_code`, `status`, `fuel_level`, dll.) wajib. Field operator dan `lora` opsional, sehingga perangkat lama tetap bisa mengirim data.

## 5. Logika fusi sensor (kunci "akurasi")

Konstanta di `ExcatrackController`:

| Konstanta | Nilai | Fungsi |
|---|---|---|
| `SEAT_WEIGHT_THRESHOLD_KG` | 30 kg | Di bawah ini dianggap kursi kosong |
| `VISION_CONFIDENCE_THRESHOLD` | 0.5 | Di bawah ini deteksi YOLO ditolak |
| `OPERATOR_ALERT_COOLDOWN_MINUTES` | 30 menit | Cegah alert dobel |

Aturan:

| Berat kursi | YOLO | Hasil fusi | `sensor_agreement` |
|---|---|---|---|
| ≥ 30 kg | detected & conf ≥ 0.5 | `operator_present = true` | `both` |
| < 30 kg | tidak detected | `operator_present = false` | `both` |
| ≥ 30 kg | tidak detected | `operator_present = false` | `conflict` |
| < 30 kg | detected | `operator_present = false` | `conflict` |
| ada | tidak ada data | mengikuti sensor yang ada | `seat_only` / `vision_only` |
| tidak ada data | tidak ada data | `null` (unknown) | `none` |

**Alert dibuat** bila `status = ON` **dan** `operator_present = false` **dan** kedua sensor tersedia (`both`/`conflict`). Bila data belum ada, sistem menampilkan status "Belum ada data" dan **tidak** membuat alert agar tidak false alarm.

## 6. Tampilan dashboard

- Kartu **Operator Aktif** + jumlah mesin ON tanpa operator.
- Panel **Monitoring Operator**: kartu per unit berisi berat kursi, YOLO confidence, status fusi, RSSI LoRa, dan waktu update. Panel ikut segar otomatis lewat `/api/fleet` setiap 10 detik.
- Banner alert otomatis berganti teks untuk `OPERATOR_MISSING`.
- Kolom **Operator (Sensor)** di tabel armada: berat kursi + confidence YOLO.
- Popup peta menampilkan status operator.
- Export CSV ikut membawa data operator.
- Riwayat: `GET /api/operator-detections?unit_code=EXC-001&limit=20`.

## 7. Keamanan

- `LORA_GATEWAY_TOKEN` di `.env` Laravel harus sama dengan `GATEWAY_TOKEN` di sketch gateway.
- Gateway mengirim header `X-Gateway-Token`; server membandingkan dengan `hash_equals`.
- Jika token dikosongkan, autentikasi dimatikan hanya untuk mode demo.

## 8. Kalibrasi & commissioning

1. Kursi kosong → tare HX711, catat offset.
2. Beri beban 10 kg → hitung `LOAD_CELL_SCALE`.
3. Pasang kamera menghadap kursioperator, hindari silau langsung.
4. Uji YOLO: orang duduk → `d=1`, orang lewat → `d=0`.
5. Uji fusi: tas 5 kg di kursi → harus tetap `operator_present = false`.
6. Uji LoRa: jarak 100–500 m, amati RSSI di response/dashboard.
7. Uji alert: nyalakan mesin tanpa operator → muncull `OPERATOR_MISSING` dalam ≤ 1 siklus kirim.
8. Uji kooldown: kirim berulang → alert tidak dobel dalam 30 menit.

## 9. File terkait

> Firmware node/gateway disimpan secara lokal dan **tidak disertakan** dalam repositori ini (fokus saat ini pada web & backend).

| File | Isi |
|---|---|
| `app/Http/Controllers/ExcatrackController.php` | Validasi, fusi, alert, history |
| `database/migrations/2026_12_01_03000*` | Skema operator |
| `resources/views/dashboard.blade.php` | Tampilan operator |

## 10. Contoh uji cepat dari terminal

```bash
curl -X POST http://127.0.0.1:8000/api/telemetry \
  -H "Content-Type: application/json" \
  -H "X-Gateway-Token: excatrack-gateway-2026" \
  -d '{
    "unit_code":"EXC-001",
    "status":"ON",
    "fuel_level":148.5,
    "seat_weight_kg":5,
    "operator_detected":false,
    "vision_confidence":0.12,
    "lora":{"rssi":-87,"snr":9.2,"gateway_id":"GW-BATAM-01"}
  }'
```

Respons diharapkan: `201`, `operator_present: false`, `operator_missing_detected: true`.
