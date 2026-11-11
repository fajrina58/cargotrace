# Entity Relationship Diagram (ERD) & Data Model — CargoTrace

Dokumen ini merupakan spesifikasi arsitektur data lengkap untuk platform **CargoTrace (Global Shipment Visibility & Tracking Platform)**, yang disusun mengacu pada seluruh kebutuhan pada [brief dosen (docs/brief.md)](file:///c:/xampp/htdocs/cargotrace/docs/brief.md).

---

## 1. Diagram Mermaid ERD

Diagram ERD di bawah merepresentasikan 11 entitas basis data (9 tabel minimum brief + tabel `delay_settings` + tabel Sanctum `personal_access_tokens`), relasi foreign key, constraint, dan tipe data kolom.

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "places/owns (customer_id)"
    CARRIERS ||--o{ SHIPMENTS : "transports (carrier_id)"
    LOCATIONS ||--o{ SHIPMENTS : "originates from (origin_id)"
    LOCATIONS ||--o{ SHIPMENTS : "delivers to (destination_id)"
    DELAY_SETTINGS ||--o{ SHIPMENTS : "applies rule (delay_setting_id)"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "logs progress"
    LOCATIONS |o--o{ TRACKING_EVENTS : "occurs at (location_id)"
    USERS ||--o{ TRACKING_EVENTS : "logged by (created_by)"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "incurs"
    TRACKING_EVENTS |o--o{ SHIPMENT_EXCEPTIONS : "reported via (tracking_event_id)"
    USERS |o--o{ SHIPMENT_EXCEPTIONS : "resolved by (resolved_by)"
    USERS ||--o{ NOTIFICATIONS : "receives"
    SHIPMENTS |o--o{ NOTIFICATIONS : "relates to (shipment_id)"
    USERS |o--o{ AUDIT_LOGS : "performed by (user_id)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "authenticates"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "ADMIN, OPERATOR, CUSTOMER"
        string phone
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }

    CARRIERS {
        bigint id PK
        string name
        string code UK
        string service_type "SEA_FREIGHT, AIR_FREIGHT, LAND_TRANSPORT, MULTIMODAL"
        string contact_email
        string contact_phone
        string website
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    LOCATIONS {
        bigint id PK
        string name
        string code UK
        string type "PORT, AIRPORT, WAREHOUSE, HUB, TERMINAL"
        string address
        string city
        string country
        string country_code
        decimal latitude "DECIMAL(10,7)"
        decimal longitude "DECIMAL(10,7)"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    DELAY_SETTINGS {
        bigint id PK
        string group_name UK "Group A (12h), Group B (18h), Group C (24h)"
        int delay_threshold_hours "Threshold delay utama (12/18/24 jam)"
        decimal low_threshold_hours "Batas jam severity LOW (0-6 jam)"
        decimal medium_threshold_hours "Batas jam severity MEDIUM (6-24 jam)"
        boolean is_active
        string description
        timestamp created_at
        timestamp updated_at
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK "Nomor tracking unik (misal CTG-2026-0001)"
        bigint customer_id FK "Relasi ke USERS (role CUSTOMER)"
        bigint carrier_id FK "Relasi ke CARRIERS"
        bigint origin_id FK "Relasi ke LOCATIONS (origin)"
        bigint destination_id FK "Relasi ke LOCATIONS (destination)"
        bigint delay_setting_id FK "Aturan delay kelompok yang dipakai"
        string cargo_type "Jenis muatan logistik"
        decimal total_weight "Total berat muatan (kg)"
        decimal total_volume "Total volume muatan (cbm)"
        datetime expected_departure "Jadwal rencana keberangkatan"
        datetime expected_arrival "Jadwal rencana tiba (dasar delay)"
        datetime estimated_arrival "ETA terkini dari perjalanan/operator"
        datetime actual_departure "Waktu aktual keberangkatan"
        datetime actual_arrival "Waktu aktual tiba di tujuan"
        string current_status "CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED"
        boolean is_delayed "Status keterlambatan (ETA > expected_arrival)"
        int delay_duration_minutes "Durasi keterlambatan dalam menit"
        string delay_severity "NONE, LOW, MEDIUM, HIGH"
        text delay_reason "Alasan keterlambatan & parameter acuan"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "Soft deletes hanya di shipments"
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK "Relasi ke SHIPMENTS"
        string item_name "Nama barang muatan"
        string sku "Kode barang / Stock Keeping Unit"
        int quantity "Jumlah unit barang"
        decimal weight "Berat barang (kg)"
        decimal volume "Volume barang (cbm)"
        string hs_code "Harmonized System Code untuk kepabeanan"
        timestamp created_at
        timestamp updated_at
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK "Relasi ke SHIPMENTS"
        bigint location_id FK "Relasi opsional ke LOCATIONS"
        string event_type "Tipe checkpoint event"
        string status "Status shipment saat checkpoint dicatat"
        string location_name "Nama lokasi teks checkpoint"
        decimal latitude "DECIMAL(10,7)"
        decimal longitude "DECIMAL(10,7)"
        datetime event_time "Waktu kejadian event (kronologis)"
        text description "Keterangan detail checkpoint"
        boolean is_exception "Penanda apakah event merupakan exception"
        bigint created_by FK "Relasi ke USERS (operator pembuat)"
        timestamp created_at "Append-only: tanpa updated_at"
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK "Relasi ke SHIPMENTS"
        bigint tracking_event_id FK "Relasi opsional ke TRACKING_EVENTS"
        string exception_type "CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE"
        string severity "LOW, MEDIUM, HIGH"
        string status "OPEN, INVESTIGATING, RESOLVED"
        string title "Judul ringkas kendala"
        text description "Detail kronologi kendala"
        datetime detected_at "Waktu gangguan terdeteksi"
        datetime resolved_at "Waktu gangguan diselesaikan"
        bigint resolved_by FK "Relasi opsional ke USERS penyelesai"
        text resolution_notes "Catatan penyelesaian exception"
        timestamp created_at
        timestamp updated_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK "Relasi ke USERS penerima notifikasi"
        bigint shipment_id FK "Relasi opsional ke SHIPMENTS terkait"
        string type "Jenis notifikasi sistem"
        string title "Judul notifikasi"
        text message "Pesan lengkap notifikasi"
        boolean is_read "Status telah dibaca"
        datetime read_at "Waktu notifikasi dibaca"
        timestamp created_at
        timestamp updated_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK "Relasi opsional ke USERS (aktor)"
        string action "Aksi: CREATE, UPDATE, DELETE, STATUS_TRANSITION, dll"
        string auditable_type "Nama model entitas (App\\Models\\Shipment)"
        bigint auditable_id "ID entitas yang dimodifikasi"
        json old_values "State sebelum perubahan"
        json new_values "State sesudah perubahan"
        string ip_address "IP address pengguna"
        text user_agent "Header User Agent klien"
        timestamp created_at "Waktu audit tercatat"
    }
```

---

## 2. Tabel Kardinalitas Relasi (Cardinality Table)

| Parent Table | Child Table | Cardinality | Relasi Foreign Key | Sifat & Perilaku Relasi |
| :--- | :--- | :---: | :--- | :--- |
| `users` | `shipments` | 1 : N (One-to-Many) | `shipments.customer_id` → `users.id` | Satu customer dapat memiliki banyak shipment; setiap shipment wajib terhubung ke tepat satu customer (`RESTRICT` on delete). |
| `carriers` | `shipments` | 1 : N (One-to-Many) | `shipments.carrier_id` → `carriers.id` | Satu carrier menangani banyak shipment (`RESTRICT` on delete). |
| `locations` | `shipments` (Origin) | 1 : N (One-to-Many) | `shipments.origin_id` → `locations.id` | Satu lokasi asal digunakan oleh banyak shipment (`RESTRICT` on delete). |
| `locations` | `shipments` (Destination) | 1 : N (One-to-Many) | `shipments.destination_id` → `locations.id` | Satu lokasi tujuan digunakan oleh banyak shipment (`RESTRICT` on delete). |
| `delay_settings` | `shipments` | 1 : N (One-to-Many) | `shipments.delay_setting_id` → `delay_settings.id` | Konfigurasi threshold skenario kelompok yang dijadikan acuan perhitungan delay pada shipment (`SET NULL` on delete). |
| `shipments` | `shipment_items` | 1 : N (One-to-Many) | `shipment_items.shipment_id` → `shipments.id` | Satu shipment memiliki satu atau lebih detail item muatan (`CASCADE` on delete). |
| `shipments` | `tracking_events` | 1 : N (One-to-Many) | `tracking_events.shipment_id` → `shipments.id` | Riwayat perjalanan logistik tersusun dari baris-baris event historis append-only (`CASCADE` on delete). |
| `locations` | `tracking_events` | 1 : N (One-to-Many) | `tracking_events.location_id` → `locations.id` | Checkpoint dapat mereferensikan master lokasi tertentu, atau nullable jika koordinat dinamis di laut/jalan (`SET NULL` on delete). |
| `users` | `tracking_events` | 1 : N (One-to-Many) | `tracking_events.created_by` → `users.id` | Setiap event tracking mencatat operator/aktor pembuat event (`RESTRICT` on delete). |
| `shipments` | `shipment_exceptions` | 1 : N (One-to-Many) | `shipment_exceptions.shipment_id` → `shipments.id` | Satu shipment dapat mengalami beberapa kendala/exception operasional (`CASCADE` on delete). |
| `tracking_events`| `shipment_exceptions` | 1 : N (One-to-Many) | `shipment_exceptions.tracking_event_id` → `tracking_events.id` | Exception dapat dipicu oleh tracking checkpoint tertentu (`SET NULL` on delete). |
| `users` | `shipment_exceptions` | 1 : N (One-to-Many) | `shipment_exceptions.resolved_by` → `users.id` | Operator yang menyelesaikan exception dicatat (`SET NULL` on delete). |
| `users` | `notifications` | 1 : N (One-to-Many) | `notifications.user_id` → `users.id` | Satu pengguna menerima banyak notifikasi sistem (`CASCADE` on delete). |
| `shipments` | `notifications` | 1 : N (One-to-Many) | `notifications.shipment_id` → `shipments.id` | Notifikasi dapat merujuk ke shipment tertentu (`SET NULL` on delete). |
| `users` | `audit_logs` | 1 : N (One-to-Many) | `audit_logs.user_id` → `users.id` | Jejak audit mencatat user yang melakukan tindakan (`SET NULL` on delete agar audit log tidak hilang jika akun dihapus). |
| `users` | `personal_access_tokens` | 1 : N (One-to-Many) | `personal_access_tokens.tokenable_id` → `users.id` | Satu pengguna dapat memiliki beberapa API token Sanctum aktif (`CASCADE` on delete). |

---

## 3. Data Dictionary Lengkap

### 3.1. Tabel `users`
Menyimpan akun pengguna platform dengan role-based access control (RBAC).

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik pengguna. |
| `name` | `VARCHAR(255)` | `NOT NULL` | Nama lengkap pengguna. |
| `email` | `VARCHAR(255)` | `NOT NULL`, `UK` | Alamat email unik (digunakan untuk login). |
| `password` | `VARCHAR(255)` | `NOT NULL` | Password hash aman (Bcrypt/Argon2id). |
| `role` | `ENUM('ADMIN', 'OPERATOR', 'CUSTOMER')` | `NOT NULL`, `DEFAULT 'CUSTOMER'` | Peran otorisasi sistem sesuai brief. |
| `phone` | `VARCHAR(50)` | `NULL` | Nomor kontak telepon/WhatsApp pengguna. |
| `remember_token` | `VARCHAR(100)` | `NULL` | Token sesi remember me bawaan Laravel. |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu pendaftaran akun dibuat. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu terakhir akun diperbarui. |

---

### 3.2. Tabel `personal_access_tokens` (Laravel Sanctum)
Tabel standar Laravel Sanctum untuk manajemen token otentikasi REST API.

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik token. |
| `tokenable_type` | `VARCHAR(255)` | `NOT NULL` | Morph class model pemilik token (`App\Models\User`). |
| `tokenable_id` | `BIGINT UNSIGNED` | `NOT NULL` | ID user pemilik token. |
| `name` | `VARCHAR(255)` | `NOT NULL` | Nama label token (misal: "Mobile App", "Postman Client"). |
| `token` | `VARCHAR(64)` | `NOT NULL`, `UK` | Hash SHA-256 string token otentikasi. |
| `abilities` | `TEXT` | `NULL` | Hak akses token dalam format JSON (misal: `["*"]`). |
| `last_used_at` | `TIMESTAMP` | `NULL` | Timestamp kapan token terakhir digunakan untuk request. |
| `expires_at` | `TIMESTAMP` | `NULL` | Timestamp kedaluwarsa token. |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu token digenerate. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu token diperbarui. |

---

### 3.3. Tabel `carriers`
Menyimpan master data mitra pengangkut / penyedia jasa transportasi logistik (shipping line, maskapai kargo, trucking).

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik carrier. |
| `name` | `VARCHAR(255)` | `NOT NULL` | Nama resmi perusahaan carrier (misal: "Maersk Line", "DHL Express"). |
| `code` | `VARCHAR(50)` | `NOT NULL`, `UK` | Kode unik carrier (misal: "MAEU", "DHLX", "MSCU"). |
| `service_type` | `ENUM('SEA_FREIGHT', 'AIR_FREIGHT', 'LAND_TRANSPORT', 'MULTIMODAL')` | `NOT NULL`, `DEFAULT 'MULTIMODAL'` | Moda utama transportasi yang dilayani. |
| `contact_email` | `VARCHAR(255)` | `NULL` | Alamat email customer support / dispatch carrier. |
| `contact_phone` | `VARCHAR(50)` | `NULL` | Nomor telepon kontak carrier. |
| `website` | `VARCHAR(255)` | `NULL` | Situs resmi carrier. |
| `is_active` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 1` | Status operasional carrier (1 = aktif, 0 = non-aktif). |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu carrier ditambahkan ke sistem. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu data carrier terakhir diubah. |

---

### 3.4. Tabel `locations`
Menyimpan titik simpul logistik dunia (pelabuhan, bandar udara, gudang, terminal transfer) dengan koordinat presisi.

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik lokasi. |
| `name` | `VARCHAR(255)` | `NOT NULL` | Nama lokasi simpul (misal: "Port of Tanjung Priok", "Port of Rotterdam"). |
| `code` | `VARCHAR(50)` | `NOT NULL`, `UK` | Kode lokasi internasional (UN/LOCODE misal: "IDTPK", "NLRTM", "SGSIN"). |
| `type` | `ENUM('PORT', 'AIRPORT', 'WAREHOUSE', 'HUB', 'TERMINAL')` | `NOT NULL`, `DEFAULT 'PORT'` | Klasifikasi fasilitas simpul logistik. |
| `address` | `VARCHAR(255)` | `NULL` | Alamat fisik fasilitas. |
| `city` | `VARCHAR(100)` | `NOT NULL` | Kota lokasi berada. |
| `country` | `VARCHAR(100)` | `NOT NULL` | Nama negara lokasi berada. |
| `country_code` | `VARCHAR(10)` | `NOT NULL` | Kode negara ISO 2-huruf (misal: "ID", "NL", "SG"). |
| `latitude` | `DECIMAL(10, 7)` | `NOT NULL` | Koordinat lintang dengan presisi tinggi untuk peta Leaflet.js. |
| `longitude` | `DECIMAL(10, 7)` | `NOT NULL` | Koordinat bujur dengan presisi tinggi untuk peta Leaflet.js. |
| `is_active` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 1` | Status simpul logistik (1 = aktif, 0 = tutup/non-aktif). |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu simpul didaftarkan. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu simpul diperbarui. |

---

### 3.5. Tabel `delay_settings`
Menyimpan konfigurasi ambang batas (threshold) keterlambatan dan parameter severity agar dapat dikonfigurasi per kelompok pengujian (Group A: 12 jam, Group B: 18 jam, Group C: 24 jam) sesuai Slide 08, 20, dan 23 brief.

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik konfigurasi aturan delay. |
| `group_name` | `VARCHAR(50)` | `NOT NULL`, `UK` | Nama skenario kelompok (misal: "Group A", "Group B", "Group C", "Standard"). |
| `delay_threshold_hours` | `INT` | `NOT NULL`, `DEFAULT 24` | Ambang keterlambatan utama skenario (misal: 12, 18, atau 24 jam). |
| `low_threshold_hours` | `DECIMAL(5, 2)` | `NOT NULL`, `DEFAULT 6.00` | Batas maksimum durasi keterlambatan untuk kategori severity `LOW` (0–6 jam). |
| `medium_threshold_hours` | `DECIMAL(5, 2)` | `NOT NULL`, `DEFAULT 24.00` | Batas maksimum durasi keterlambatan untuk kategori severity `MEDIUM` (>6–24 jam). Keterlambatan di atas nilai ini menjadi `HIGH`. |
| `is_active` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 1` | Menandakan apakah aturan ini aktif sebagai acuan default sistem. |
| `description` | `VARCHAR(255)` | `NULL` | Penjelasan skenario (misal: "Skenario Group A: Rute Southeast Asia ke Europe"). |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu konfigurasi dibuat. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu konfigurasi terakhir diubah. |

---

### 3.6. Tabel `shipments`
Tabel utama penyimpan muatan pengiriman barang, lifecycle status, jadwal, estimasi kedatangan (ETA), kalkulasi delay, dan relasi multi-lokasi.

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik internal shipment. |
| `shipment_number` | `VARCHAR(50)` | `NOT NULL`, `UK` | Nomor resi/tracking bisnis unik (misal: "CTG-2026-0001"). |
| `customer_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `users(id)` | User customer pemilik sah shipment (untuk isolasi otorisasi). |
| `carrier_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `carriers(id)` | Maskapai pengangkut yang ditugaskan. |
| `origin_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `locations(id)` | Lokasi pelabuhan/bandara awal keberangkatan. |
| `destination_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `locations(id)` | Lokasi pelabuhan/bandara tujuan akhir. |
| `delay_setting_id` | `BIGINT UNSIGNED` | `NULL`, `FK` → `delay_settings(id)` | Konfigurasi aturan delay kelompok yang digunakan shipment ini. |
| `cargo_type` | `VARCHAR(100)` | `NOT NULL` | Jenis muatan (misal: "Electronics", "Textiles", "Perishables"). |
| `total_weight` | `DECIMAL(10, 2)` | `NOT NULL` | Total berat gabungan barang (kilogram). |
| `total_volume` | `DECIMAL(10, 2)` | `NOT NULL` | Total kubikasi gabungan muatan (CBM). |
| `expected_departure` | `DATETIME` | `NOT NULL` | Rencana awal jadwal keberangkatan kapal/pesawat. |
| `expected_arrival` | `DATETIME` | `NOT NULL` | Rencana awal jadwal tiba (baseline penentu delay). |
| `estimated_arrival` | `DATETIME` | `NULL` | ETA dinamis terkini berdasarkan update operasional/cuaca. |
| `actual_departure` | `DATETIME` | `NULL` | Waktu riil saat shipment berangkat (`PICKED_UP`/`IN_TRANSIT`). |
| `actual_arrival` | `DATETIME` | `NULL` | Waktu riil saat kargo tiba di tujuan (`DELIVERED`). |
| `current_status` | `ENUM('CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED')` | `NOT NULL`, `DEFAULT 'CREATED'` | Status siklus hidup saat ini (dikendalikan state machine). |
| `is_delayed` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 0` | Boolean flag (1 jika ETA > expected_arrival, 0 jika on-time). |
| `delay_duration_minutes` | `INT` | `NOT NULL`, `DEFAULT 0` | Durasi keterlambatan dalam menit (`ETA - expected_arrival`). |
| `delay_severity` | `ENUM('NONE', 'LOW', 'MEDIUM', 'HIGH')` | `NOT NULL`, `DEFAULT 'NONE'` | Kategori keparahan delay sesuai aturan deterministik. |
| `delay_reason` | `TEXT` | `NULL` | Alasan keterlambatan & ringkasan komparasi nilai waktu acuan. |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu shipment pertama kali dibuat di sistem. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu data shipment terakhir diperbarui. |
| `deleted_at` | `TIMESTAMP` | `NULL` | Timestamp soft delete (khusus tabel shipments sesuai brief). |

---

### 3.7. Tabel `shipment_items`
Menyimpan rincian komoditas/item fisik di dalam suatu kontainer pengiriman.

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik item. |
| `shipment_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `shipments(id)` | Induk shipment tempat item terdaftar. |
| `item_name` | `VARCHAR(255)` | `NOT NULL` | Nama komoditas/barang. |
| `sku` | `VARCHAR(100)` | `NULL` | Kode inventaris/SKU barang jika ada. |
| `quantity` | `INT` | `NOT NULL`, `DEFAULT 1` | Kuantitas jumlah unit fisik. |
| `weight` | `DECIMAL(10, 2)` | `NOT NULL` | Berat barang (kg). |
| `volume` | `DECIMAL(10, 2)` | `NULL` | Volume barang (CBM). |
| `hs_code` | `VARCHAR(50)` | `NULL` | Harmonized System Code untuk dokumentasi bea cukai. |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu pencatatan item. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu pengubahan data item. |

---

### 3.8. Tabel `tracking_events`
Menyimpan riwayat kronologis perjalanan kargo. Tabel ini dirancang **append-only** (hanya `created_at`, tanpa `updated_at`) untuk menjamin integritas catatan audit historis.

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik checkpoint tracking event. |
| `shipment_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `shipments(id)` | Shipment yang dipantau perjalanannya. |
| `location_id` | `BIGINT UNSIGNED` | `NULL`, `FK` → `locations(id)` | Simpul fasilitas lokasi (jika terdaftar di master location). |
| `event_type` | `VARCHAR(50)` | `NOT NULL` | Tipe event (misal: `PICKED_UP`, `DEPARTED`, `IN_TRANSIT`, `CUSTOMS_CHECK`, `ARRIVED`, `DELIVERED`, `EXCEPTION`). |
| `status` | `VARCHAR(50)` | `NOT NULL` | Status shipment saat event dicatat. |
| `location_name` | `VARCHAR(255)` | `NOT NULL` | Label nama lokasi kejadian yang dapat dibaca manusia. |
| `latitude` | `DECIMAL(10, 7)` | `NULL` | Koordinat lintang posisi checkpoint untuk plot rute Leaflet.js. |
| `longitude` | `DECIMAL(10, 7)` | `NULL` | Koordinat bujur posisi checkpoint untuk plot rute Leaflet.js. |
| `event_time` | `DATETIME` | `NOT NULL` | Waktu fisik kejadian checkpoint (digunakan untuk urutan kronologis). |
| `description` | `TEXT` | `NOT NULL` | Deskripsi naratif kejadian yang tampil pada timeline customer. |
| `is_exception` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 0` | Penanda khusus jika event ini terkait gangguan operasional. |
| `created_by` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `users(id)` | User (operator/admin) yang menginputkan event ke sistem. |
| `created_at` | `TIMESTAMP` | `NOT NULL` | Waktu rekor baris data masuk ke basis data (append-only). |

---

### 3.9. Tabel `shipment_exceptions`
Menyimpan insiden anomali atau gangguan operasional pada shipment beserta severity, status investigasi, dan rekaman resolusinya.

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik exception. |
| `shipment_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `shipments(id)` | Shipment yang mengalami insiden. |
| `tracking_event_id` | `BIGINT UNSIGNED` | `NULL`, `FK` → `tracking_events(id)` | Tracking event yang mengawali/memuat insiden ini (jika ada). |
| `exception_type` | `ENUM('CUSTOMS_HOLD', 'WEATHER_DELAY', 'PORT_CONGESTION', 'DAMAGED', 'MISROUTED', 'DOCUMENTATION_ISSUE')` | `NOT NULL` | 6 jenis gangguan wajib sesuai Slide 08 brief dosen. |
| `severity` | `ENUM('LOW', 'MEDIUM', 'HIGH')` | `NOT NULL`, `DEFAULT 'MEDIUM'` | Tingkat keparahan dampak terhadap waktu/biaya/keselamatan. |
| `status` | `ENUM('OPEN', 'INVESTIGATING', 'RESOLVED')` | `NOT NULL`, `DEFAULT 'OPEN'` | Status alur penanganan masalah oleh operator logistik. |
| `title` | `VARCHAR(255)` | `NOT NULL` | Ringkasan judul exception (misal: "Kontainer ditahan Bea Cukai"). |
| `description` | `TEXT` | `NOT NULL` | Uraian lengkap penyebab dan kronologi kendala. |
| `detected_at` | `DATETIME` | `NOT NULL` | Waktu pertama kali gangguan terdeteksi di lapangan. |
| `resolved_at` | `DATETIME` | `NULL` | Waktu saat masalah resmi dinyatakan selesai. |
| `resolved_by` | `BIGINT UNSIGNED` | `NULL`, `FK` → `users(id)` | Operator yang bertanggung jawab menyelesaikan masalah. |
| `resolution_notes` | `TEXT` | `NULL` | Penjelasan langkah mitigasi dan penyelesaian yang dilakukan. |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu insiden dicatat di sistem. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu rekor insiden terakhir diubah/diperbarui statusnya. |

---

### 3.10. Tabel `notifications`
Menyimpan notifikasi in-app untuk pengguna (Customer atau Operator) terkait perubahan status perjalanan, alert keterlambatan, atau insiden baru.

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik notifikasi. |
| `user_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FK` → `users(id)` | Pengguna penerima notifikasi. |
| `shipment_id` | `BIGINT UNSIGNED` | `NULL`, `FK` → `shipments(id)` | Shipment terkait notifikasi (jika ada). |
| `type` | `VARCHAR(100)` | `NOT NULL` | Kategori notifikasi (misal: `STATUS_CHANGED`, `DELAY_DETECTED`, `EXCEPTION_RAISED`, `EXCEPTION_RESOLVED`). |
| `title` | `VARCHAR(255)` | `NOT NULL` | Judul singkat notifikasi. |
| `message` | `TEXT` | `NOT NULL` | Isi pesan notifikasi yang dibaca pengguna. |
| `is_read` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 0` | Status keterbacaan (0 = belum dibaca, 1 = sudah dibaca). |
| `read_at` | `DATETIME` | `NULL` | Waktu notifikasi ditandai telah dibaca. |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu notifikasi dikirimkan sistem. |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu notifikasi diubah. |

---

### 3.11. Tabel `audit_logs`
Menyimpan rekam jejak (audit trail) untuk seluruh perubahan penting pada sistem (perubahan status shipment, modulasi data kargo, resolusi exception) guna memverifikasi kepatuhan dan integritas data (Slide 05, 10, 11 brief).

| Kolom | Tipe Data MySQL | Constraints | Deskripsi |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Identifier unik baris audit. |
| `user_id` | `BIGINT UNSIGNED` | `NULL`, `FK` → `users(id)` | Pengguna yang melakukan aksi (`NULL` jika aksi otomatis sistem). |
| `action` | `VARCHAR(100)` | `NOT NULL` | Kata kerja aksi (misal: `CREATE`, `UPDATE`, `STATUS_TRANSITION`, `DELETE`, `RESOLVE_EXCEPTION`). |
| `auditable_type` | `VARCHAR(100)` | `NOT NULL` | Nama class model yang dimodifikasi (`App\Models\Shipment`). |
| `auditable_id` | `BIGINT UNSIGNED` | `NOT NULL` | Primary key dari record entitas yang diaudit. |
| `old_values` | `JSON` | `NULL` | Snapshot nilai atribut sebelum aksi dijalankan. |
| `new_values` | `JSON` | `NULL` | Snapshot nilai atribut sesudah aksi berhasil disimpan. |
| `ip_address` | `VARCHAR(45)` | `NULL` | Alamat IP jaringan aktor (IPv4 atau IPv6). |
| `user_agent` | `TEXT` | `NULL` | Header string agen browser/klien API. |
| `created_at` | `TIMESTAMP` | `NOT NULL` | Waktu persis saat kejadian audit terjadi (append-only). |

---

## 4. Daftar Index & Unique Constraint

Untuk menjaga integritas referensial dan mengoptimalkan performa query (terutama pagination server-side, pencarian dashboard, dan penyusunan urutan timeline peta), index berikut wajib diterapkan pada migrasi database:

| Tabel | Nama Index / Constraint | Tipe | Kolom Tercakup | Tujuan & Kebutuhan Bisnis |
| :--- | :--- | :--- | :--- | :--- |
| `users` | `users_email_unique` | `UNIQUE` | `email` | Mencegah pendaftaran email ganda. |
| `users` | `users_role_index` | `INDEX` | `role` | Mempercepat filter daftar pengguna berdasarkan role (Admin/Operator/Customer). |
| `personal_access_tokens` | `pat_token_unique` | `UNIQUE` | `token` | Integritas token otentikasi Sanctum. |
| `personal_access_tokens` | `pat_tokenable_index` | `INDEX` | `tokenable_type`, `tokenable_id` | Pencarian token milik user tertentu saat request API. |
| `carriers` | `carriers_code_unique` | `UNIQUE` | `code` | Menjamin keunikan kode carrier logistik. |
| `locations` | `locations_code_unique` | `UNIQUE` | `code` | Keunikan kode UN/LOCODE simpul pelabuhan/bandara. |
| `locations` | `locations_lat_lng_index`| `INDEX` | `latitude`, `longitude` | Optimasi query pencarian geografis / bounding box peta. |
| `delay_settings` | `delay_settings_group_unique` | `UNIQUE` | `group_name` | Keunikan nama konfigurasi skenario kelompok. |
| `shipments` | `shipments_number_unique` | `UNIQUE` | `shipment_number` | Menjamin keunikan nomor pelacakan kargo. |
| `shipments` | `shipments_customer_index`| `INDEX` | `customer_id` | Isolasi akses data: customer hanya dapat melihat shipment miliknya. |
| `shipments` | `shipments_status_index` | `INDEX` | `current_status` | Mempercepat filter dropdown status pada dashboard & tabel. |
| `shipments` | `shipments_delayed_index` | `INDEX` | `is_delayed`, `delay_severity` | Mempercepat metrik KPI keterlambatan pada dashboard. |
| `shipments` | `shipments_dates_index` | `INDEX` | `expected_arrival`, `estimated_arrival` | Mempercepat kalkulasi cron job deteksi delay & pencarian range tanggal. |
| `shipments` | `shipments_deleted_at_index` | `INDEX` | `deleted_at` | Optimasi query soft deletes bawaan Eloquent Laravel. |
| `shipments` | `shipments_dashboard_composite` | `COMPOSITE INDEX` | `customer_id`, `current_status`, `is_delayed` | Query gabungan dashboard per customer & operator. |
| `shipment_items` | `items_shipment_id_index` | `INDEX` | `shipment_id` | Menarik daftar detail barang muatan suatu shipment. |
| `tracking_events` | `tracking_shipment_time_idx` | `COMPOSITE INDEX` | `shipment_id`, `event_time` | **Kritis:** Memastikan urutan kronologis timeline perjalanan tersortir secara cepat tanpa file-sort. |
| `tracking_events` | `tracking_is_exception_idx` | `INDEX` | `shipment_id`, `is_exception` | Menampilkan penanda khusus exception pada timeline. |
| `shipment_exceptions` | `exceptions_shipment_idx` | `INDEX` | `shipment_id`, `status` | Mempercepat pencarian open exceptions pada dashboard operator. |
| `shipment_exceptions` | `exceptions_type_sev_idx` | `INDEX` | `exception_type`, `severity` | Analisis agregasi jenis kendala operasional logistik. |
| `notifications` | `notif_user_unread_index` | `COMPOSITE INDEX` | `user_id`, `is_read` | Mempercepat perhitungan badge lonceng notifikasi belum dibaca. |
| `audit_logs` | `audit_auditable_index` | `COMPOSITE INDEX` | `auditable_type`, `auditable_id` | Menampilkan riwayat perubahan detail suatu shipment tertentu. |
| `audit_logs` | `audit_created_at_index` | `INDEX` | `created_at` | Menampilkan log audit terbaru untuk Administrator. |

---

## 5. Aturan Transisi Status (Shipment Lifecycle State Machine)

Sesuai instruksi Slide 06 brief, status pengiriman harus **dikendalikan oleh business rules yang divalidasi di backend pada Service Layer**, bukan diisi secara bebas:

```
[CREATED] ────────> [BOOKED] ────────> [PICKED_UP] ────────> [IN_TRANSIT] ────────> [DELIVERED]
```

### 5.1. Matriks Transisi yang Diizinkan

| Status Asal (*From*) | Status Tujuan (*To*) yang Diizinkan | Syarat & Validasi Backend |
| :--- | :--- | :--- |
| *(None / Baru)* | `CREATED` | Validasi payload: customer valid, carrier valid, origin & destination berbeda, data item barang terisi. |
| `CREATED` | `BOOKED` | Konfirmasi bahwa carrier telah menyetujui pemesanan ruang kargo. |
| `BOOKED` | `PICKED_UP` | Barang telah diterima di origin warehouse/terminal. Mengisi `actual_departure`. |
| `PICKED_UP` | `IN_TRANSIT` | Armada (kapal/pesawat/truk) telah berangkat meninggalkan origin menuju transit/destination. |
| `IN_TRANSIT` | `DELIVERED` | Kargo telah sampai di destinasi akhir dan diserahkan kepada pihak penerima. Mengisi `actual_arrival`. |
| `DELIVERED` | *(Status Lain)* | **DILARANG KERAS (TERMINAL STATE).** Status `DELIVERED` tidak boleh mundur ke status manapun untuk mencegah fraud atau data corruption (Slide 06). |

### 5.2. Aturan Bisnis Terkait Transisi Status
1. **Pencatatan Tracking Otomatis:** Setiap transisi status shipment wajib secara atomik (dalam database transaction) menambahkan satu baris event baru ke tabel `tracking_events`.
2. **Audit Log:** Setiap transisi status wajib dicatat ke tabel `audit_logs` dengan `action = 'STATUS_TRANSITION'`, mencatat aktor, nilai status lama, dan nilai status baru.
3. **Pemberitahuan:** Customer pemilik shipment secara otomatis mendapatkan rekor baru di tabel `notifications` setiap kali status kargonya bergeser.

---

## 6. Aturan Deterministik Perhitungan Delay & Threshold Skenario Kelompok

Sesuai Slide 08 dan Slide 20 brief, pendeteksian keterlambatan bersifat **deterministik, transparan, dan dapat diuji secara otomatis**, tanpa bergantung pada dugaan AI/ML:

### 6.1. Rumus Komputasi Keterlambatan
Keterlambatan dihitung dengan membandingkan **`estimated_arrival` (ETA)** terkini terhadap **`expected_arrival`** (jadwal rencana awal):

$$\text{delay\_duration\_minutes} = \max\left(0, \frac{\text{ETA} - \text{expected\_arrival}}{60\text{ detik}}\right)$$

1. **Kondisi On-Time:**
   - Jika $\text{ETA} \le \text{expected\_arrival}$, maka:
     - `is_delayed = false`
     - `delay_duration_minutes = 0`
     - `delay_severity = 'NONE'`
     - `delay_reason = "Shipment on schedule. Estimated arrival matches or precedes expected arrival."`

2. **Kondisi Delayed:**
   - Jika $\text{ETA} > \text{expected\_arrival}$, maka:
     - `is_delayed = true`
     - `delay_duration_minutes` diisi selisih menit.
     - `delay_reason` mencatat komparasi nilai: `Expected: YYYY-MM-DD HH:mm, ETA: YYYY-MM-DD HH:mm, Delay: X hours (Exceeds threshold).`

### 6.2. Penentuan Tingkat Keparahan (Severity Classification)
Batas waktu jam dihitung secara dinamis dari tabel `delay_settings` yang direferensikan oleh shipment:

| Durasi Keterlambatan ($T$ dalam jam) | Kategori Severity | Deskripsi & Tindakan Sistem |
| :--- | :---: | :--- |
| $T = 0$ jam | `NONE` | Pengiriman tepat waktu. |
| $0 < T \le \text{low\_threshold\_hours}$ (default: $\le 6$ jam) | `LOW` | Keterlambatan ringan, tidak mengganggu rantai pasok secara signifikan. |
| $\text{low\_threshold\_hours} < T \le \text{medium\_threshold\_hours}$ (default: $>6$ s.d. $24$ jam) | `MEDIUM` | Keterlambatan sedang; membutuhkan pemantauan berkala dan penyesuaian jadwal transit. |
| $T > \text{medium\_threshold\_hours}$ (default: $>24$ jam) atau $T \ge \text{delay\_threshold\_hours}$ kelompok | `HIGH` | Keterlambatan berat; memicu notifikasi prioritas tinggi kepada Customer dan Operator. |

### 6.3. Parameter Unik Skenario Kelompok (Slide 23 Brief)
Tabel `delay_settings` disiapkan dengan data seeder khusus untuk skenario unik ujian:
- **Group A:** Rute Southeast Asia → Europe, `delay_threshold_hours = 12`, exception utama: `CUSTOMS_HOLD`.
- **Group B:** Rute Asia → North America, `delay_threshold_hours = 18`, exception utama: `WEATHER_DELAY`.
- **Group C:** Rute Southeast Asia → Australia, `delay_threshold_hours = 24`, exception utama: `DOCUMENTATION_ISSUE`.
- **Pengaturan Mudah Saat Interview:** Dosen dapat meminta pengubahan threshold saat sesi live interview langsung melalui tabel `delay_settings` atau parameter API tanpa merombak hardcode logika program.

---

## 7. Penjelasan Keputusan Desain (Design Decisions Rationale)

1. **Dua Foreign Key ke `locations` pada `shipments` (`origin_id` dan `destination_id`):**
   - *Keputusan:* Menggunakan dua relasi terpisah ke tabel master `locations`.
   - *Alasan:* Kargo logistik selalu memiliki titik keberangkatan resmi dan titik penerima akhir. Menghubungkan keduanya ke tabel `locations` yang sama menstandarkan nama pelabuhan/bandara, kode UN/LOCODE, serta koordinat peta Leaflet tanpa redudansi string alamat mentah.

2. **Tabel `tracking_events` Append-Only (Tanpa `updated_at`):**
   - *Keputusan:* Menghapus kolom `updated_at` pada `tracking_events` dan hanya menyertakan `created_at`.
   - *Alasan:* Sesuai arahan Slide 07 ("Tracking event bersifat historis; jangan menimpa event lama ketika status baru ditambahkan"). Riwayat perjalanan adalah catatan faktual abadi (immutable event stream). Jika ada perubahan atau pembatalan, dibuat event baru yang merefleksikan kejadian tersebut.

3. **Soft Deletes Hanya pada Tabel `shipments`:**
   - *Keputusan:* Hanya menyematkan kolom `deleted_at` pada tabel `shipments`.
   - *Alasan:* Master data (`users`, `carriers`, `locations`) dikendalikan dengan flag `is_active`. Riwayat (`tracking_events`, `audit_logs`) dilarang dihapus. Khusus pengiriman (`shipments`), pembatalan atau pengarsipan memerlukan soft delete agar data relasi (items, exceptions, logs) tetap utuh untuk kebutuhan audit tanpa merusak integritas database.

4. **Pemisahan `delay_settings` dari Hardcoded Config:**
   - *Keputusan:* Membuat tabel mandiri `delay_settings` dan menyematkan foreign key `delay_setting_id` pada `shipments`.
   - *Alasan:* Memenuhi persyaratan skenario kelompok unik (Slide 20 & 23) di mana threshold 12, 18, atau 24 jam dan batas severity dapat diatur dan diubah dengan fleksibel saat wawancara code ownership oleh dosen, tanpa memerlukan deployment ulang kode.

5. **Penggunaan Tipe Data `DECIMAL(10, 7)` untuk Koordinat:**
   - *Keputusan:* Menggunakan `DECIMAL(10, 7)` untuk `latitude` dan `longitude` di tabel `locations` dan `tracking_events`.
   - *Alasan:* Akurasi hingga 7 angka desimal memberikan presisi posisi hingga sub-meter (~1,1 cm), sangat ideal untuk penempatan pin Leaflet.js pada dermaga pelabuhan, gerbang bea cukai, atau terminal kargo tanpa distorsi *floating-point arithmetic*.

6. **Format JSON pada `old_values` dan `new_values` di `audit_logs`:**
   - *Keputusan:* Menyimpan snapshot perubahan dalam tipe data native `JSON`.
   - *Alasan:* Memungkinkan pencatatan mutasi field yang dinamis pada berbagai entitas tanpa perlu membuat puluhan kolom spesifik per tabel. Mendukung query JSON MySQL 8+ jika sewaktu-waktu diperlukan filter historis.

7. **Isolasi Kepemilikan Customer (`customer_id`):**
   - *Keputusan:* Menyematkan `customer_id` yang terhubung ke `users.id` di tabel `shipments`.
   - *Alasan:* Menjamin penegakan otorisasi di level database dan backend service (Slide 05 & 13), sehingga Customer hanya dapat membaca data shipment miliknya sendiri melalui query scoping `where('customer_id', auth()->id())`.

---

## 8. Checklist Pemetaan Kebutuhan Brief ke Skema Database

Berikut adalah bukti kepatuhan menyeluruh skema database terhadap setiap poin kebutuhan di dalam Slide 01 hingga Slide 25:

| Nomor Slide | Kebutuhan pada Brief Dosen | Tabel Database Terkait | Kolom & Mekanisme yang Memenuhi |
| :---: | :--- | :--- | :--- |
| **03** | Mengelola shipment, carrier, lokasi, dan tracking events. | `shipments`, `carriers`, `locations`, `tracking_events` | Terpenuhi melalui tabel `shipments` yang berelasi ke `carriers`, `locations` (origin & destination), dan `tracking_events`. |
| **03 & 08** | Deteksi keterlambatan berdasarkan aturan terdefinisi & tampilkan alasan. | `shipments`, `delay_settings` | Kolom `is_delayed`, `delay_duration_minutes`, `delay_severity`, `delay_reason`, berelasi ke `delay_settings`. |
| **03 & 08** | Kelola exception dan tampilkan metrik operasional. | `shipment_exceptions` | Kolom `exception_type`, `severity`, `status`, `detected_at`, `resolved_at`, `resolved_by`. |
| **05** | Role-based access control (Admin, Logistics Operator, Customer). | `users` | Kolom `role` (`ENUM('ADMIN', 'OPERATOR', 'CUSTOMER')`). |
| **05 & 13** | Customer hanya dapat melihat shipment miliknya. | `shipments` | Kolom `customer_id` berelasi ke `users.id` untuk query scoping otorisasi. |
| **05 & 10** | Audit log untuk mencatat aktor, aksi, waktu, dan entity. | `audit_logs` | Kolom `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `ip_address`, `created_at`. |
| **06** | Status lifecycle terkontrol: `CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`. | `shipments` | Kolom `current_status` (`ENUM`) dengan validasi state machine di backend Service Layer. |
| **06** | Data shipment minimal: number, customer, carrier, origin, destination, cargo type, weight/vol, departure/arrival. | `shipments` | Kolom `shipment_number`, `customer_id`, `carrier_id`, `origin_id`, `destination_id`, `cargo_type`, `total_weight`, `total_volume`, `expected_departure`, `expected_arrival`. |
| **07** | Tracking event historis (append-only), urutan kronologis, tanpa menimpa data lama. | `tracking_events` | Tabel append-only tanpa `updated_at`, memiliki `event_time`, dan composite index `(shipment_id, event_time)`. |
| **07** | Penanda event exception dan koordinat lat/long checkpoint. | `tracking_events` | Kolom `is_exception` (boolean), `latitude`, `longitude` (`DECIMAL(10,7)`), `created_by`. |
| **08** | 6 jenis exception wajib, severity, status `OPEN` / `INVESTIGATING` / `RESOLVED`. | `shipment_exceptions` | `exception_type` (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`), `severity`, `status`. |
| **08** | Simpan waktu deteksi dan penyelesaian exception. | `shipment_exceptions` | Kolom `detected_at`, `resolved_at`, `resolved_by`, `resolution_notes`. |
| **08 & 20** | Rule delay 0–6 jam LOW, >6–24 jam MEDIUM, >24 jam HIGH, threshold per kelompok configurable. | `delay_settings`, `shipments` | Kolom `delay_threshold_hours`, `low_threshold_hours`, `medium_threshold_hours` pada `delay_settings`. |
| **09** | Koordinat lokasi presisi untuk Leaflet.js (origin, destination, checkpoints). | `locations`, `tracking_events` | Kolom `latitude` & `longitude` bertipe `DECIMAL(10, 7)`. |
| **10** | Dashboard metrik (in transit, delivered, delayed, open exceptions). | `shipments`, `shipment_exceptions` | Index khusus `status`, `is_delayed`, `severity` pada `shipments` & `status` pada `shipment_exceptions`. |
| **10** | Server-side pagination, search, dan multi-filter (number, status, carrier, dates). | `shipments` | Index pada `shipment_number`, `current_status`, `carrier_id`, `customer_id`, dan composite search index. |
| **10** | In-app notification untuk customer dan operator. | `notifications` | Tabel `notifications` lengkap dengan `user_id`, `shipment_id`, `type`, `title`, `message`, `is_read`, `read_at`. |
| **11** | 9 tabel minimum dari dosen: users, shipments, shipment_items, carriers, locations, tracking_events, shipment_exceptions, notifications, audit_logs. | Seluruh 9 tabel | Seluruh 9 tabel tersedia lengkap ditambah `delay_settings` dan `personal_access_tokens`. |
| **12 & 14** | Otentikasi token REST API menggunakan Laravel Sanctum. | `personal_access_tokens` | Tabel token Sanctum resmi dengan hash `token`, `tokenable`, dan timestamp kedaluwarsa. |
| **16** | Soft delete hanya diterapkan pada tabel yang dibutuhkan. | `shipments` | Kolom `deleted_at` hanya disertakan pada tabel `shipments`, tidak pada tabel riwayat audit/tracking. |
| **23** | Skenario unik kelompok (Group A: 12h/customs, Group B: 18h/weather, Group C: 24h/docs). | `delay_settings` | Record skenario disimpan di `delay_settings` dan siap diubah saat evaluasi ujian. |

