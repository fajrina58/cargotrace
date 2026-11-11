# Software Architecture & Engineering Guideline — CargoTrace

Dokumen ini merupakan panduan arsitektur perangkat lunak untuk platform **CargoTrace (Global Shipment Visibility & Tracking Platform)**, yang disusun berpatokan pada instruksi [brief dosen (docs/brief.md)](file:///c:/xampp/htdocs/cargotrace/docs/brief.md) (Slide 14, 15, dan 16).

---

## 1. Prinsip Utama Arsitektur

Prinsip fundamental rekayasa sistem CargoTrace adalah **pemisahan tanggung jawab (*Separation of Concerns*)**:
- **Controllers** bersifat ramping (*thin controllers*) yang hanya bertugas menangani HTTP request, memanggil form request validation, mendelegasikan pemrosesan ke Service Layer, dan mengembalikan HTTP response (JSON untuk REST API atau Blade View untuk web).
- **Service Layer** menampung seluruh aturan bisnis (*business rules*), validasi transisi status, kalkulasi durasi/severity keterlambatan, agregasi dashboard, orkestrasi database transaction (`DB::transaction`), serta pemanggilan integrasi API eksternal.
- **Models / Eloquent** hanya mendefinisikan relasi antar tabel, scope query, casting tipe data, dan mass-assignment protection (`$fillable`).
- **HTTP Client Wrappers** mengisolasi integrasi pihak ketiga (Open-Meteo / Nominatim Geocoding), menangani kegagalan jaringan, timeout, dan memastikan API keys tidak bocor.

```mermaid
flowchart TD
    Client["Klien (Browser / Postman / Mobile App)"] -->|"HTTP Request + Bearer Token / Session"| Routes["Laravel Routes & Middleware\n(Auth, Sanctum, Role, Throttle)"]
    
    subgraph Presentation_Layer ["Presentation & Controller Layer"]
        Routes --> Controllers["Controllers (Thin)\n- ShipmentController\n- TrackingController\n- Api\\ShipmentApiController\n- DashboardController"]
        Controllers --> FormRequests["Form Requests\n- StoreShipmentRequest\n- AddTrackingEventRequest\n- CreateExceptionRequest"]
    end

    subgraph Service_Layer ["Business Logic & Service Layer"]
        Controllers --> ShipmentService["ShipmentService\n- Lifecycle & State Transitions\n- Shipment CRUD & Soft Deletes"]
        Controllers --> TrackingService["TrackingService\n- Append-Only Event Stream\n- Chronological Order Validation"]
        Controllers --> EtaService["EtaService\n- Deterministic Delay Calculation\n- Severity Threshold Evaluation"]
        Controllers --> ExceptionService["ExceptionService\n- Exception Lifecycle (Open/Investigating/Resolved)\n- Resolution Auditing"]
        Controllers --> ExternalApiService["ExternalApiService\n- Weather Service (Open-Meteo)\n- Geocoding Service (Nominatim)"]
        Controllers --> AuditService["AuditService\n- Snapshot Old/New Values to JSON"]
    end

    subgraph Persistence_Layer ["Persistence & Database Layer"]
        ShipmentService --> Eloquent["Eloquent ORM Models\n(User, Shipment, TrackingEvent, etc.)"]
        TrackingService --> Eloquent
        EtaService --> Eloquent
        ExceptionService --> Eloquent
        AuditService --> Eloquent
        Eloquent --> Database[("MySQL Database\n- 11 Tables with Foreign Keys & Indexes")]
    end

    subgraph External_Services ["Layanan Eksternal"]
        ExternalApiService -->|"Laravel HTTP Client (Timeout & Fallback)"| ExtAPI["External APIs\n- Open-Meteo Weather API\n- OpenStreetMap / Nominatim Geocoding"]
    end
```

---

## 2. Struktur Service Layer

### 2.1. `ShipmentService`
- **Fungsi:** Mengelola penciptaan, pembaruan, dan siklus hidup shipment.
- **Tanggung Jawab Teknis:**
  - Menghasilkan nomor pelacakan unik (`shipment_number`) dengan format terstandarisasi (contoh: `CTG-YYYYMMDD-XXXX`).
  - Memvalidasi state transition menggunakan matriks status yang sah (`CREATED` $\rightarrow$ `BOOKED` $\rightarrow$ `PICKED_UP` $\rightarrow$ `IN_TRANSIT` $\rightarrow$ `DELIVERED`).
  - Mencegah perubahan kembali jika status telah mencapai terminal state `DELIVERED`.
  - Memastikan pencatatan `actual_departure` saat status mencapai `PICKED_UP`/`IN_TRANSIT` dan `actual_arrival` saat status mencapai `DELIVERED`.
  - Memanggil `DB::transaction()` agar perubahan status, pembuatan record `tracking_events`, dan pencatatan `audit_logs` bersifat atomik.

### 2.2. `TrackingService`
- **Fungsi:** Mengelola pencatatan checkpoint riwayat perjalanan fisik kargo.
- **Tanggung Jawab Teknis:**
  - Menegakkan sifat **append-only** (hanya melakukan operasi `INSERT`, tanpa ada mekanisme `UPDATE` atau `DELETE` pada riwayat event).
  - Memvalidasi konsistensi kronologis: `event_time` tidak boleh berada sebelum waktu awal keberangkatan atau setelah status shipment diserahkan (`DELIVERED`).
  - Menandai flag `is_exception = true` jika checkpoint terjadi karena kendala rute atau penahanan inspeksi pelabuhan.
  - Memperbarui lokasi koordinat terkini (*current location*) yang akan di-plot pada peta Leaflet.js.

### 2.3. `EtaService`
- **Fungsi:** Menjalankan komputasi deterministik status keterlambatan dan klasifikasi tingkat keparahan (*delay severity*).
- **Tanggung Jawab Teknis:**
  - Mengambil acuan batas waktu (*threshold*) dari tabel `delay_settings` yang terasosiasi dengan shipment (misal: 12 jam untuk Group A, 18 jam untuk Group B, 24 jam untuk Group C).
  - Melakukan komparasi:
    $$\Delta t = \text{estimated\_arrival} - \text{expected\_arrival}$$
  - Jika $\Delta t > 0$, maka:
    - `is_delayed = true`
    - `delay_duration_minutes = round(\Delta t / 60)`
    - Menentukan `delay_severity` (`LOW`, `MEDIUM`, `HIGH`) berdasarkan parameter ambang batas.
    - Menyusun string naratif `delay_reason` yang transparan dan dapat diaudit (misal: `"Keterlambatan 8.5 jam terdeteksi akibat antrean dermaga. Melebihi threshold kelompok (12 jam: Level Medium)."`).
  - Jika $\Delta t \le 0$, maka `is_delayed = false`, `delay_duration_minutes = 0`, `delay_severity = 'NONE'`.

### 2.4. `ExceptionService`
- **Fungsi:** Mengelola alur penanganan insiden operasional.
- **Tanggung Jawab Teknis:**
  - Memvalidasi 6 kategori exception resmi: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`.
  - Mengelola transisi status insiden: `OPEN` $\rightarrow$ `INVESTIGATING` $\rightarrow$ `RESOLVED`.
  - Mencatat metadata resolusi: waktu penyelesaian (`resolved_at`), identitas operator penanggung jawab (`resolved_by`), dan catatan mitigasi (`resolution_notes`).
  - Memicu notifikasi prioritas tinggi kepada aktor yang berwenang.

### 2.5. `ExternalApiService` (Integrasi Weather & Geocoding)
- **Fungsi:** Mengabstraksi komunikasi HTTP ke layanan penyedia data luar.
- **Tanggung Jawab Teknis:**
  - Menggunakan `Illuminate\Support\Facades\Http`.
  - Menerapkan batasan timeout yang ketat (misal: 3–5 detik) dan mekanisme retry (`Http::timeout(5)->retry(2, 200)`).
  - Menangani error secara anggun (*graceful failure*): jika API cuaca atau geocoding down, sistem tidak boleh menghasilkan HTTP 500 fatal; sistem mencatat peringatan di log dan mengembalikan fallback data yang aman.
  - Sesuai Slide 09 brief: tidak mengklaim cuaca sebagai prediksi mutlak keterlambatan, melainkan sebagai data kontekstual pelengkap operasional.

---

## 3. Desain Keamanan & Otorisasi (Security & RBAC)

Sesuai Slide 13 & 16 brief:
1. **Autentikasi Ganda:**
   - Sesi Cookie berbasis Web (Laravel Breeze / Blade) untuk antarmuka web interaktif pengguna.
   - Token Bearer berbasis Laravel Sanctum (`personal_access_tokens`) untuk endpoint REST API.
2. **Server-Side Authorization (Policies & Gates):**
   - `ShipmentPolicy`:
     - Method `view`: Customer hanya dapat melihat jika `shipment->customer_id === auth()->id()`. Operator dan Admin dapat melihat seluruh kargo.
     - Method `create`, `update`, `transitionStatus`: Hanya role `OPERATOR` dan `ADMIN`.
     - Method `delete`: Hanya role `ADMIN`.
   - `TrackingEventPolicy`:
     - Method `create`: Hanya role `OPERATOR` dan `ADMIN`.
     - Method `update`, `delete`: Mengembalikan `false` secara permanen (menjamin immutability).
3. **Validasi & Proteksi Input:**
   - Seluruh payload request divalidasi ketat melalui class `FormRequest` terdedikasi.
   - Proteksi mass-assignment dengan `$fillable` eksplisit pada setiap model Eloquent.
   - Pencegahan Cross-Site Scripting (XSS) melalui Blade templating automatic escaping (`{{ ... }}`).
   - Pencegahan Cross-Site Request Forgery (CSRF) pada setiap form web mutation.
   - Pencegahan SQL Injection melalui parameterized queries bawaan Eloquent & Query Builder.

---

## 4. Standar Kontrak REST API (API Contract & Quality Rules)

Sesuai petunjuk Slide 12 dan 13 brief, seluruh endpoint REST API menggunakan format JSON terstandarisasi:

### 4.1. Format Respons Sukses
```json
{
  "success": true,
  "message": "Shipment status updated successfully.",
  "data": {
    "id": 1,
    "shipment_number": "CTG-2026-0001",
    "current_status": "IN_TRANSIT",
    "is_delayed": true,
    "delay_duration_minutes": 510,
    "delay_severity": "MEDIUM",
    "delay_reason": "Estimated arrival exceeds expected arrival by 8.5 hours."
  }
}
```

### 4.2. Format Respons Error
Respons error dirancang informatif bagi pengembang/klien tetapi tidak membocorkan informasi internal server atau stack trace:
```json
{
  "success": false,
  "message": "The given transition from DELIVERED to IN_TRANSIT is not allowed.",
  "errors": {
    "current_status": [
      "Shipment has reached terminal state DELIVERED and cannot be modified."
    ]
  }
}
```

### 4.3. Konvensi Status Code HTTP
- `200 OK`: Pengambilan data atau pembaruan resource berhasil.
- `201 Created`: Pembuatan resource baru berhasil (misal: pembuatan shipment atau checkpoint tracking).
- `401 Unauthorized`: Klien belum terotentikasi atau token Sanctum tidak valid/kedaluwarsa.
- `403 Forbidden`: Klien terotentikasi namun tidak memiliki hak akses (contoh: Customer mencoba mengakses kargo milik Customer lain).
- `404 Not Found`: Resource yang diminta tidak ditemukan di database.
- `422 Unprocessable Entity`: Kegagalan validasi input atau pelanggaran aturan bisnis status lifecycle.
- `500 Internal Server Error`: Kesalahan tak terduga di sisi server (stack trace disembunyikan dalam mode produksi).

---

## 5. Ringkasan Endpoint REST API Wajib

| Method | Endpoint | Fungsi | Akses Role |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Mendaftarkan akun customer baru | Publik |
| `POST` | `/api/login` | Mendapatkan token autentikasi Sanctum | Publik |
| `POST` | `/api/logout` | Revoke token autentikasi Sanctum | Autentikasi |
| `GET` | `/api/user` | Mendapatkan data profil dan role saat ini | Autentikasi |
| `GET` | `/api/shipments` | Daftar shipment (terfilter & terpaginasi) | Scoped Customer / Operator / Admin |
| `POST` | `/api/shipments` | Membuat shipment baru beserta rincian item | Operator, Admin |
| `GET` | `/api/shipments/{id}` | Detail lengkap shipment, timeline, dan koordinat | Pemilik / Operator / Admin |
| `PUT/PATCH` | `/api/shipments/{id}` | Mengubah informasi shipment & transisi status | Operator, Admin |
| `DELETE` | `/api/shipments/{id}` | Soft delete shipment | Admin |
| `GET` | `/api/shipments/{id}/tracking`| Mengambil urutan kronologis tracking checkpoint | Pemilik / Operator / Admin |
| `POST` | `/api/shipments/{id}/tracking`| Menambahkan checkpoint perjalanan baru | Operator, Admin |
| `GET` | `/api/carriers` | Mengambil daftar master carrier | Autentikasi |
| `POST` | `/api/carriers` | Menambahkan carrier baru | Admin |
| `GET` | `/api/locations` | Mengambil daftar master lokasi / simpul pelabuhan | Autentikasi |
| `POST` | `/api/locations` | Menambahkan lokasi baru beserta koordinat | Admin |
| `GET` | `/api/shipments/{id}/exceptions`| Mengambil daftar insiden pada shipment | Pemilik / Operator / Admin |
| `POST` | `/api/shipments/{id}/exceptions`| Melaporkan gangguan operasional baru | Operator, Admin |
| `PATCH` | `/api/exceptions/{id}` | Mengubah status insiden (`INVESTIGATING`/`RESOLVED`)| Operator, Admin |

