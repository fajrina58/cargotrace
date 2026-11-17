# Panduan Lengkap Wawancara & Sidang UAS (Code Ownership Interview Guide)

> **Antigravity UAS — Web Programming 2**  
> **Platform:** CargoTrace (Global Shipment Visibility & Tracking Platform)  
> **Dasar Penilaian:** Slide 19 & Slide 20 Brief UAS Dosen (*"Demo membuktikan aplikasi berjalan; interview membuktikan mahasiswa memahami implementasinya."*)

---

## DAFTAR PERTANYAAN POPULER & KUNCI JAWABAN TEKNIS

---

### 1. Pertanyaan: "Mengapa relasi antara Carrier ke Shipment dan Shipment ke TrackingEvent menggunakan `hasMany`?" (Slide 19)

**Jawaban Anda:**
- **Carrier ke Shipment (`hasMany`):**
  Dalam domain logistik nyata, satu perusahaan maskapai/pelayaran (*Carrier*, misal: Maersk Line) mengangkut ratusan atau ribuan kontainer dan pengiriman (*Shipments*) yang berbeda secara bersamaan. Di model Eloquent [app/Models/Carrier.php](file:///c:/xampp/htdocs/cargotrace/app/Models/Carrier.php), relasinya:
  ```php
  public function shipments(): HasMany {
      return $this->hasMany(Shipment::class, 'carrier_id');
  }
  ```
- **Shipment ke TrackingEvent (`hasMany`):**
  Setiap satu pengiriman barang melewati banyak titik pos pemeriksaan (*checkpoints*) dari pelabuhan asal, pos transit selat, pos bea cukai, hingga pelabuhan tujuan. Setiap titik dicatat sebagai riwayat terpisah (*stream*). Relasi di [app/Models/Shipment.php](file:///c:/xampp/htdocs/cargotrace/app/Models/Shipment.php):
  ```php
  public function trackingEvents(): HasMany {
      return $this->hasMany(TrackingEvent::class, 'shipment_id')->orderBy('event_time', 'asc');
  }
  ```

---

### 2. Pertanyaan: "Bagaimana cara sistem mencegah status pengiriman yang melompat atau mundur (*Invalid Status Transition*)?" (Slide 06, Slide 16, Slide 19)

**Jawaban Anda:**
Sistem menggunakan pola **State Machine Deterministik** di dalam Service Layer [app/Services/ShipmentService.php](file:///c:/xampp/htdocs/cargotrace/app/Services/ShipmentService.php):
1. **Urutan Siklus Hidup yang Sah:**
   $$\text{CREATED} \longrightarrow \text{BOOKED} \longrightarrow \text{PICKED\_UP} \longrightarrow \text{IN\_TRANSIT} \longrightarrow \text{DELIVERED}$$
2. **Pencegahan Lompatan & Mundur:**
   Di dalam metode `transitionStatus()`, ada matriks validasi transisi:
   ```php
   $allowedTransitions = [
       ShipmentStatus::CREATED->value => [ShipmentStatus::BOOKED->value],
       ShipmentStatus::BOOKED->value => [ShipmentStatus::PICKED_UP->value],
       ShipmentStatus::PICKED_UP->value => [ShipmentStatus::IN_TRANSIT->value],
       ShipmentStatus::IN_TRANSIT->value => [ShipmentStatus::DELIVERED->value],
       ShipmentStatus::DELIVERED->value => [], // Terminal state, terkunci permanen
   ];
   ```
3. Jika ada request yang mencoba mengubah `CREATED` langsung ke `DELIVERED`, atau memundurkan `DELIVERED` ke `IN_TRANSIT`, sistem melempar `ValidationException` dengan HTTP status **422 Unprocessable Content**.
4. Status `DELIVERED` adalah **terminal / final**: begitu barang sampai dan diterima, statusnya dikunci permanen (*immutable*) dan tidak dapat diubah lagi.

---

### 3. Pertanyaan: "Coba ubah delay threshold sesuai skenario kelompok sekarang juga!" (Slide 19 & Slide 23)

**Jawaban Anda:**
Platform CargoTrace dirancang cerdas dengan **Database-Driven Rule Engine** via tabel `delay_settings`, sehingga kita **tidak perlu hardcode kodingan**:
- **Skenario Group A (Slide 23):** Threshold = 12 Jam (Customs Hold)
- **Skenario Group B (Slide 23):** Threshold = 18 Jam (Weather Delay)
- **Skenario Group C (Slide 23):** Threshold = 24 Jam (Documentation Issue)

**Cara Mengubahnya Langsung di Hadapan Dosen:**
1. **Lewat Database / GUI:**
   Buka tabel `delay_settings` di phpMyAdmin (`http://localhost/phpmyadmin`), ubah nilai `delay_threshold_hours` pada baris kelompok terkait (misal dari 12 ke 18 atau 24).
2. **Lewat Kode Service [app/Services/EtaService.php](file:///c:/xampp/htdocs/cargotrace/app/Services/EtaService.php):**
   Tunjukkan fungsi `calculateDelay()`:
   ```php
   $delayMinutes = $estimatedArrival->diffInMinutes($expectedArrival, false);
   // Threshold diambil secara dinamis dari $shipment->delaySetting->delay_threshold_hours
   $thresholdMinutes = ($shipment->delaySetting?->delay_threshold_hours ?? 12) * 60;
   $isDelayed = $delayMinutes > $thresholdMinutes;
   ```
   *Klasifikasi Keparahan (Severity):*
   - `0 - 6 jam`: **LOW**
   - `> 6 - 24 jam`: **MEDIUM**
   - `> 24 jam`: **HIGH**

---

### 4. Pertanyaan: "Bagaimana proteksi Customer Data Isolation bekerja? Apakah hanya menyembunyikan tombol di frontend?" (Slide 13 & Slide 16)

**Jawaban Anda:**
*"Tidak, Pak/Bu. Kami menerapkan otorisasi ketat di sisi server (Backend Enforcement) menggunakan Laravel Policy & Eloquent Scope, bukan sekadar menyembunyikan tombol HTML."*

1. **Pada Controller Web & REST API:**
   Di [app/Services/ShipmentService.php](file:///c:/xampp/htdocs/cargotrace/app/Services/ShipmentService.php):
   ```php
   if ($user->isCustomer()) {
       $query->where('customer_id', $user->id);
   }
   ```
2. **Pada Route Show / Detail (`GET /api/shipments/{id}`):**
   Jika Customer A mencoba menebak ID shipment milik Customer B di URL, controller langsung mengecek:
   ```php
   if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
       return response()->json([
           'success' => false,
           'message' => 'Forbidden: You do not have permission to view this shipment.'
       ], 403);
   }
   ```
3. Hal ini sudah dibuktikan dengan automated test `customer isolation customer cannot view another customers shipment` yang lulus 100%.

---

### 5. Pertanyaan: "Mengapa tabel `tracking_events` dan `audit_logs` tidak memiliki kolom `updated_at` (Append-Only)?" (Slide 07 & Slide 11)

**Jawaban Anda:**
Dalam standar logistik dan audit forensik keamanan, jejak perjalanan fisik kontainer dan jejak riwayat aktivitas adalah **data historis permanen (*immutable*)**.
- Checkpoint fisik di pelabuhan atau di laut tidak boleh diedit atau dimanipulasi tanggalnya setelah terjadi.
- Jika ada pembaruan posisi, operator harus menambahkan baris event baru (*append-only*), bukan menimpa data masa lalu.
- Oleh karena itu, di migration dan model Eloquent, `$timestamps = false` dengan hanya kolom `created_at` atau `event_time`.

---

### 6. Pertanyaan: "Bagaimana penanganan kegagalan jika layanan eksternal cuaca (Open-Meteo) atau peta (OpenStreetMap) sedang down / offline?" (Slide 09 & Slide 15)

**Jawaban Anda:**
Di Service [app/Services/External/WeatherService.php](file:///c:/xampp/htdocs/cargotrace/app/Services/External/WeatherService.php):
1. **Timeout & Retry:** Kami menyetel batas waktu maksimal request 5 detik via Laravel HTTP Client:
   ```php
   $response = Http::timeout(5)->retry(2, 200)->get('https://api.open-meteo.com/v1/forecast', [...]);
   ```
2. **Graceful Degradation (Degradasi Anggun):**
   Jika koneksi internet mati atau Open-Meteo gagal merespons, sistem menangkapnya dengan blok `try-catch` dan mengembalikan status `offline` dengan pesan fallback yang aman, **sehingga aplikasi web dan mobile tidak akan pernah mengalami crash / error 500**.
3. **Pemberitahuan Kepatuhan (Slide 09):** Sesuai instruksi Slide 09, sistem mencantumkan disclaimer bahwa data cuaca disediakan sebagai konteks lingkungan pelayaran dan bukan klaim prediksi delay mutlak.

---

### 7. Pertanyaan: "Mengapa logika bisnis ditaruh di Service Layer dan bukan di Controller?" (Slide 15)

**Jawaban Anda:**
Sesuai panduan arsitektur di Slide 15:
`Browser / Client` &rarr; `Routes + Middleware` &rarr; `Controllers` &rarr; `Service Layer` &rarr; `Models / Eloquent`

1. **Prinsip Single Responsibility & Clean Code:**
   Controller hanya bertugas menerima HTTP request, memvalidasi input, dan mengembalikan HTTP response / view.
2. **Reusabilitas Antarmuka Ganda (Dual Interface):**
   Karena CargoTrace memiliki 2 antarmuka: **Web Blade** dan **REST API Sanctum**, kedua controller ini memanggil Service yang sama (`ShipmentService`, `EtaService`, `ExceptionService`, `DashboardService`). Logika perhitungan delay dan validasi status tidak perlu ditulis dua kali (*Don't Repeat Yourself - DRY*).

---

### 8. Pertanyaan: "Apa akibatnya jika Request Validation dihapus?" (Slide 19)

**Jawaban Anda:**
1. **Kerentanan Keamanan:** Membuka celah *Mass Assignment* (misal user mendaftar lalu menyisipkan payload `"role": "ADMIN"` untuk membajak akun menjadi admin).
2. **Integritas Database Rusak:** Koordinat latitude/longitude bisa dimasukkan angka ngawur (misal latitude > 90 atau teks alfabet), yang menyebabkan peta Leaflet.js rusak/blank.
3. **Data Anomali:** Tanggal kedatangan (*arrival*) bisa dibuat lebih awal daripada tanggal keberangkatan (*departure*).
*Dengan Form Request Validation, seluruh input disaring ketat di pintu masuk sebelum menyentuh database.*

---

## AKUN DEMO RESMI UNTUK PENGUJIAN SIDANG

| Role | Email | Password | Akses Utama |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | `password` | Master Carriers, Locations, Soft Deletion, Global Dashboard |
| **Logistics Operator** | `operator@cargotrace.com` | `password` | Create Shipment, Checkpoints, Status Lifecycle, Exceptions |
| **Customer 1** | `customer@cargotrace.com` | `password` | Lacak Kargo Pribadi, Peta Rute, Live Weather |
| **Customer 2** | `customer2@cargotrace.com` | `password` | Isolasi Pengiriman Mandiri |

---
*Dokumen ini disusun sebagai panduan resmi penguasaan kode (code ownership) untuk UAS Web Programming 2.*
