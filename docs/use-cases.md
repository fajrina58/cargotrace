# Use Case & Role Permission Specification — CargoTrace

Dokumen ini mendefinisikan spesifikasi aktor (*roles*), matriks hak akses (*permissions matrix*), dan skenario *use case* fungsional platform **CargoTrace (Global Shipment Visibility & Tracking Platform)** mengacu pada [brief dosen (docs/brief.md)](file:///c:/xampp/htdocs/cargotrace/docs/brief.md) (khususnya Slide 05, 06, 07, 08, 10, dan 13).

---

## 1. Definisi Aktor & Peran (Roles)

Sistem CargoTrace mengimplementasikan Role-Based Access Control (RBAC) ketat yang divalidasi langsung di server (*backend middleware & policy*), mencakup 3 aktor utama:

```
                  ┌─────────────────────────────────────────┐
                  │               CARGOTRACE                │
                  └─────────────────────────────────────────┘
                                ▲        ▲        ▲
                                │        │        │
          ┌─────────────────────┴──┐     │     ┌──┴──────────────────────┐
          │                        │     │     │                         │
     ┌─────────┐              ┌─────────┐│┌─────────┐              ┌─────────┐
     │  GUEST  │              │CUSTOMER │││OPERATOR │              │  ADMIN  │
     │(Publik) │              │ (Client)│││(Logistik│              │ (System)│
     └─────────┘              └─────────┘│└─────────┘              └─────────┘
```

1. **Administrator (ADMIN)**
   - Bertanggung jawab atas tata kelola sistem, manajemen akun pengguna (`users`), konfigurasi master data logistik (`carriers`, `locations`, `delay_settings`), pengawasan seluruh pengiriman (*global visibility*), dan monitoring rekam jejak audit (*audit logs*).
2. **Logistics Operator (OPERATOR)**
   - Bertanggung jawab atas kegiatan operasional harian: pembuatan dan pembaruan data pengiriman kargo (`shipments`), pencatatan rincian muatan (`shipment_items`), penambahan checkpoint riwayat perjalanan (`tracking_events`), pembaruan estimasi waktu kedatangan (ETA), serta pelaporan dan penanganan insiden/kendala (`shipment_exceptions`).
3. **Customer (CUSTOMER)**
   - Klien pemilik barang/pengiriman yang memiliki hak akses terbatas hanya pada data kargo miliknya (*scoped visibility*): memantau status pengiriman, melihat timeline kronologis, memantau posisi kargo pada peta interaktif Leaflet.js, membaca alert keterlambatan/exception, dan menerima notifikasi sistem.

---

## 2. Matriks Hak Akses (Role Permission Matrix)

Semua pemeriksaan izin dilakukan di sisi server (*server-side authorization*) menggunakan Laravel Middleware, Form Request, dan Model Policies. Proteksi tidak hanya mengandalkan penyembunyian tombol di antarmuka frontend (Slide 05 & Slide 13).

| Modul / Kemampuan Bisnis | Tindakan Sistem (*Action*) | Guest | Customer | Logistics Operator | Administrator |
| :--- | :--- | :---: | :---: | :---: | :---: |
| **Autentikasi & Akun** | Register akun baru | ✅ | ❌ (Sudah login) | ❌ (Sudah login) | ❌ (Sudah login) |
| | Login ke sistem (Web & API) | ✅ | ✅ | ✅ | ✅ |
| | Logout & Revoke API Token | ❌ | ✅ | ✅ | ✅ |
| | Kelola profil & password sendiri | ❌ | ✅ | ✅ | ✅ |
| | Kelola seluruh pengguna (CRUD User & Role) | ❌ | ❌ | ❌ | ✅ |
| **Master Data** | Lihat master Carrier & Location | ❌ | Read Only (Dropdown) | Read Only | Full CRUD |
| | Kelola Delay Settings (Skenario Kelompok) | ❌ | ❌ | ❌ | Full CRUD |
| **Shipments** | Lihat daftar shipment | ❌ | Milik sendiri saja | Semua aktif | Semua |
| | Lihat detail shipment | ❌ | Milik sendiri saja | Ya | Ya |
| | Buat shipment baru | ❌ | ❌ | ✅ | ✅ |
| | Edit data kargo & jadwal awal | ❌ | ❌ | ✅ | ✅ |
| | Transisi status lifecycle | ❌ | ❌ | ✅ (Tervalidasi) | ✅ (Tervalidasi) |
| | Soft delete shipment | ❌ | ❌ | ❌ | ✅ |
| **Tracking Events** | Lihat timeline & peta rute | ❌ | Milik sendiri saja | Ya | Ya |
| | Tambah checkpoint tracking baru | ❌ | ❌ | ✅ (Append-only) | ✅ (Append-only) |
| | Ubah / Hapus tracking event | ❌ | ❌ | ❌ (Dilarang) | ❌ (Dilarang) |
| **Exceptions** | Lihat exception kargo | ❌ | Relevan kargonya | Semua open/investigating | Semua |
| | Laporkan/buka exception baru | ❌ | ❌ | ✅ | ✅ |
| | Update status / Resolusi exception | ❌ | ❌ | ✅ | ✅ |
| **Dashboard & Laporan** | Dashboard operasional & metrik | ❌ | Ringkasan miliknya | Metrik operasional global | Metrik operasional & sistem |
| | Filter, sortir, pagination kargo | ❌ | Milik sendiri | Semua | Semua |
| **Notifikasi & Audit** | Terima notifikasi in-app | ❌ | Milik sendiri | Milik sendiri | Milik sendiri |
| | Lihat audit log sistem | ❌ | ❌ | ❌ | ✅ |

---

## 3. Spesifikasi Rinci Use Case Utama

### UC-01: Manajemen Siklus Hidup Pengiriman (Shipment Lifecycle)
- **Aktor:** Logistics Operator, Administrator
- **Deskripsi:** Mengontrol transisi status pengiriman dari penerimaan awal hingga serah terima akhir dengan validasi ketat di Service Layer.
- **Prekondisi:** Aktor telah terautentikasi dan memiliki peran `OPERATOR` atau `ADMIN`.
- **Alur Utama (Happy Path):**
  1. Operator memilih shipment yang berstatus aktif.
  2. Operator mengajukan perubahan status ke tahap berikutnya sesuai matriks transisi valid:
     - `CREATED` → `BOOKED`
     - `BOOKED` → `PICKED_UP` (mencatat `actual_departure`)
     - `PICKED_UP` → `IN_TRANSIT`
     - `IN_TRANSIT` → `DELIVERED` (mencatat `actual_arrival`)
  3. Sistem memvalidasi apakah transisi diizinkan dari status saat ini.
  4. Sistem menyimpan status baru ke tabel `shipments`.
  5. Sistem secara atomik membuat entri baru di tabel `tracking_events`.
  6. Sistem mencatat jejak perubahan ke `audit_logs`.
  7. Sistem menerbitkan notifikasi status baru ke pemilik customer (`notifications`).
- **Alur Alternatif / Pengecualian:**
  - *Invalid Transition Attempt:* Operator mencoba melompati status (misal `CREATED` langsung `DELIVERED`) atau memundurkan status dari `DELIVERED`. Sistem menolak dengan HTTP 422 Unprocessable Entity dan pesan kesalahan deskriptif.

---

### UC-02: Pencatatan Checkpoint Perjalanan (Append-Only Tracking Event)
- **Aktor:** Logistics Operator, Administrator
- **Deskripsi:** Menambahkan titik rekaman perjalanan historis kargo beserta koordinat lintang/bujur dan keterangan aktual.
- **Prekondisi:** Shipment berstatus selain `DELIVERED`.
- **Alur Utama:**
  1. Operator memasukkan ID shipment, waktu kejadian (`event_time`), label lokasi (`location_name`), koordinat (`latitude`, `longitude`), tipe event, dan deskripsi naratif.
  2. Sistem memvalidasi koordinat berada dalam rentang valid (-90 s.d. 90 untuk latitude, -180 s.d. 180 untuk longitude).
  3. Sistem memvalidasi urutan waktu agar logis terhadap riwayat kargo.
  4. Sistem menambahkan baris baru ke tabel `tracking_events` (tanpa mengubah atau menimpa rekaman masa lalu).
  5. Jika event ini memperbarui posisi terakhir kargo, koordinat tersebut menjadi referensi marker terkini pada peta interaktif Leaflet.js.
  6. Sistem mencatat pembuatan event ke tabel `audit_logs`.

---

### UC-03: Evaluasi Keterlambatan Deterministik (ETA vs Expected Arrival)
- **Aktor:** Sistem (Otomatis) / Logistics Operator
- **Deskripsi:** Menghitung durasi selisih estimasi waktu kedatangan terhadap jadwal rencana awal, mengklasifikasikan severity, dan mencatat alasan keterlambatan.
- **Alur Utama:**
  1. Operator memperbarui `estimated_arrival` (ETA) atau sistem menerima update checkpoint baru.
  2. `EtaService` membandingkan nilai `estimated_arrival` dengan `expected_arrival`.
  3. Jika $\text{ETA} > \text{expected\_arrival}$:
     - Menghitung $\Delta t$ dalam menit.
     - Mengambil parameter threshold dari tabel `delay_settings` yang terasosiasi dengan shipment.
     - Menentukan severity:
       - $0 < \Delta t \le \text{low\_threshold}$ $\rightarrow$ `LOW`
       - $\text{low\_threshold} < \Delta t \le \text{medium\_threshold}$ $\rightarrow$ `MEDIUM`
       - $\Delta t > \text{medium\_threshold}$ atau $\ge \text{delay\_threshold\_hours}$ $\rightarrow$ `HIGH`
     - Mengupdate kolom `is_delayed = true`, `delay_duration_minutes`, `delay_severity`, dan menyusun `delay_reason`.
     - Mengirimkan alert notifikasi kepada customer dan operator jika severity meningkat.
  4. Jika $\text{ETA} \le \text{expected\_arrival}$:
     - Mengupdate `is_delayed = false`, `delay_duration_minutes = 0`, `delay_severity = 'NONE'`.

---

### UC-04: Pelaporan & Resolusi Kendala Pengiriman (Exception Management)
- **Aktor:** Logistics Operator, Administrator
- **Deskripsi:** Mencatat insiden operasional di pelabuhan/bandara/perjalanan dan melacak proses penyelesaiannya.
- **Alur Utama:**
  1. Operator memilih shipment yang mengalami kendala dan memilih tipe exception:
     - `CUSTOMS_HOLD` (Pemeriksaan bea cukai)
     - `WEATHER_DELAY` (Badai/cuaca ekstrem di laut atau udara)
     - `PORT_CONGESTION` (Kepadatan antrean dermaga bongkar muat)
     - `DAMAGED` (Kerusakan kemasan/muatan)
     - `MISROUTED` (Salah rute pengiriman)
     - `DOCUMENTATION_ISSUE` (Kekurangan dokumen izin impor/ekspor)
  2. Operator menetapkan tingkat keparahan (`LOW`, `MEDIUM`, `HIGH`) dan waktu deteksi (`detected_at`).
  3. Sistem membuat baris baru di `shipment_exceptions` dengan status `OPEN`.
  4. Operator dapat mengubah status menjadi `INVESTIGATING` saat penanganan berlangsung.
  5. Saat masalah teratasi, Operator mengisi `resolution_notes`, sistem mencatat `resolved_at = now()`, `resolved_by = auth()->id()`, dan mengubah status menjadi `RESOLVED`.
  6. Seluruh mutasi dicatat pada `audit_logs` dan diterbitkan ke `notifications`.

---

### UC-05: Pelacakan Kargo & Visualisasi Peta (Customer Tracking & Map)
- **Aktor:** Customer
- **Deskripsi:** Customer melihat progres pergerakan kargonya secara real-time melalui web portal atau mobile interface.
- **Alur Utama:**
  1. Customer membuka halaman daftar kargo miliknya (sistem secara otomatis menerapkan filter `customer_id = auth()->id()`).
  2. Customer memilih shipment tertentu untuk melihat detail.
  3. Sistem menampilkan:
     - Nomor shipment, jenis kargo, status saat ini, indikator delay (beserta alasannya jika ada).
     - Rencana jadwal departure/arrival dan estimasi ETA.
     - Peta interaktif Leaflet.js dengan marker asal (*origin*), tujuan (*destination*), dan garis jalur yang menghubungkan titik-titik koordinat dari `tracking_events`.
     - Timeline kronologis yang membedakan checkpoint normal dan checkpoint insiden/exception.
     - Riwayat kendala (*exceptions*) yang telah atau sedang terjadi beserta status penanganannya.

---

### UC-06: Monitoring Dashboard & Analisis Metrik Operasional
- **Aktor:** Logistics Operator, Administrator
- **Deskripsi:** Memberikan ringkasan analitik real-time berbasis kueri database aktual untuk memprioritaskan tindakan operasional.
- **Alur Utama:**
  1. Operator atau Admin mengakses dashboard utama.
  2. Sistem menghitung agregasi data aktual dari database:
     - Total pengiriman aktif, kargo dalam perjalanan (`IN_TRANSIT`), dan kargo selesai (`DELIVERED`).
     - Jumlah kargo yang mengalami keterlambatan (`is_delayed = true`) dan persentase On-Time Delivery Rate.
     - Jumlah kendala operasional yang masih berstatus `OPEN` atau `INVESTIGATING`.
     - Distribusi volume kargo per carrier dan per rute.
  3. Sistem menyajikan grafik interaktif (Chart.js) dan daftar prioritas shipment yang memerlukan tindak lanjut darurat (kategori delay `HIGH` atau exception `OPEN`).

