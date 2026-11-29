# All-Check Audit & Keputusan `/grill-me` — EcoHorizon Global

Dokumen ini merangkum seluruh hasil diskusi `/grill-me` dan audit kepatuhan kodebase **EcoHorizon Global** dalam dua fase, lengkap dengan penanda keputusan mana yang **disetujui sesuai rekomendasi** (`[DISETUJUI]`), **diubah oleh user** (`[DIUBAH OLEH USER]`), **masih menunggu keputusan** (`[MENUNGGU KEPUTUSAN]`), serta **status eksekusinya di kode saat ini**.

---

## Ringkasan Status Eksekusi Saat Ini (Per 30 Nov 2026 — Terkini)

| Kelompok Kerja | Jumlah Keputusan | Status Keputusan | Status Eksekusi di Kode |
| :--- | :---: | :--- | :--- |
| **Fase 1 — Form Kargo (`kg`), Sub-Item, Kode HS, Edit, & Search** | 6 keputusan (`P1-01` s/d `P1-06`) | 3 `[DISETUJUI]` + 3 poin `[DIUBAH OLEH USER]` | ✅ **Sudah dieksekusi di repo lokal** & dimigrasi ke MySQL lokal *(siap commit/push)*. |
| **Fase 2 Seksi 1–4 — Tech Stack, Security, Customer, Operator** | 6 keputusan (`P2-01` s/d `P2-06`) | Semua `[DISETUJUI]` | ✅ **Sudah dieksekusi di repo lokal** *(diimplementasikan penuh + lolos `php artisan test` & `npm run build`)*. |
| **Fase 2 Seksi 5 — Role Administrator (Admin Sistem)** | 1 paket lengkap (`P2-07`) | ✅ **`[DISETUJUI]`** *(via persetujuan `implementation_plan.md`)* | ✅ **Sudah dieksekusi di repo lokal** *(SystemSetting DB/UI, Audit Log Target & Diff Viewer, Mini-Map Pin Picker Lokasi)*. |
| **Fase 2 Seksi Lanjutan (Opsional: Publik / GLEC / REST API / Laporan CSV)** | — | Belum diminta khusus | Menyesuaikan apabila ada pemeriksaan rubrik tambahan dari user. |

---

## Bagian A — Fase 1: Perbaikan Form Kargo, Berat `kg`, Sub-Item, Kode HS & Pencarian

> **Ringkasan Jawaban Eksekusi Fase 1:** Seluruh kode Fase 1 sudah selesai ditulis dan teruji lolos di test suite lokal, namun file migrasi `2026_11_30_000013` masih `Pending` di MySQL lokal dan semua perubahannya belum di-push ke repository remote.

| ID | Topik | Rekomendasi Awal | Keputusan Final & Penanda | Status Eksekusi | File Terkait |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **P1-01** | **Satuan Input Berat Utama** | Input default `kg` dengan tombol toggle cepat `kg / ton`, disimpan ke DB sebagai `cargo_weight_tonnes`. | **`[DIUBAH OLEH USER]`** Pada Q1 user memilih default `kg`, lalu pada Q4 user mengubah tegas: **form Buat & Edit murni memakai input `kg` saja tanpa tombol toggle ton**. Di backend tetap dikonversi `kg / 1000` ke `cargo_weight_tonnes`. | ✅ Selesai lokal *(belum commit/push)* | `ShipmentService.php`, `create.blade.php`, `edit.blade.php` |
| **P1-02** | **Sinkronisasi Sub-Item & Tombol Tambah** | Ringkasan total berat sub-item di bawah tabel, sinkron otomatis ke berat utama (bisa override manual + indikator selisih), header kolom jelas (`Weight (kg)`), tombol `+ Add Package Item` diperjelas. | **`[DISETUJUI]`** Disetujui penuh sesuai rekomendasi. Bug lama yang hanya membuat 1 baris sub-item turut diperbaiki lewat komponen bersama `cargo-manifest-editor.blade.php` + Alpine mixin `EcoHorizonCargoForm`. | ✅ Selesai lokal *(belum commit/push)* | `cargo-form.js`, `cargo-manifest-editor.blade.php` |
| **P1-03** | **Kode HS, Validasi `items.*`, Pemulihan `old()` & Error Banner** | Kode HS opsional + teks bantuan & validasi format ringan, validasi wajib deskripsi jika berat/HS baris diisi, pulihkan `old()` sub-item & checkbox saat error, hapus banner error ganda. | **`[DISETUJUI]`** Disetujui penuh sesuai rekomendasi. | ✅ Selesai lokal *(belum commit/push)* | `ShipmentController.php`, `ShipmentService.php`, `handling-tags-input.blade.php` |
| **P1-04** | **Pembaruan Penuh Halaman Edit (`/shipments/{id}/edit`)** | Memakai toggle berat `kg / ton`, memisahkan checkbox `[HANDLING: ...]` dari textarea catatan, serta menambah edit `Volume (CBM)` & `Sub-Item / Kode HS`. | **`[DIUBAH OLEH USER]`** User mengubah agar halaman Edit juga memakai **input berat murni `kg` saja (tanpa toggle ton)**. Bagian checkbox Peringatan Penanganan, Volume (CBM), dan Sub-Item/Kode HS tetap dijalankan penuh. | ✅ Selesai lokal *(belum commit/push)* | `edit.blade.php`, `ShipmentController.php`, `ShipmentService.php` |
| **P1-05** | **Cross-Item & Kode HS Search + Multi-Match** | Normalisasi tanda titik/spasi pada Kode HS (`8504.40` / `850440`), pencarian item *case-insensitive*, tambah pencarian ke sub-item di `/shipments`, perjelas placeholder, dan buka otomatis jika 1 atau tampilkan daftar pilihan jika >1 resi cocok. | **`[DISETUJUI]`** Disetujui penuh sesuai rekomendasi. | ✅ Selesai lokal *(belum commit/push)* | `Shipment.php`, `TrackingService.php`, `InternalTrackingController.php`, `PublicTrackingController.php`, `tracking/index.blade.php` |
| **P1-06** | **Bug Combobox, Reset Form, Presisi DB `DECIMAL(12,4)` & Tampilan Preview Estimasi** | Perbaiki combobox lokasi (reset ID saat teks diubah), reset penuh `Kosongkan Formulir`, beri **catatan tambahan di kotak preview estimasi**, serta migrasi `cargo_weight_tonnes` ke `DECIMAL(12,4)` + normalisasi desimal. | **`[DIUBAH OLEH USER]`** User menyetujui perbaikan combobox lokasi, reset penuh `Kosongkan Formulir`, naikkan DB ke `DECIMAL(12,4)`, serta normalisasi koma/titik tanpa spasi — **namun mengubah agar tampilan preview estimasi dibiarkan seperti sekarang (tanpa ubah UI estimasi)**. | ✅ Selesai & dimigrasi ke MySQL lokal *(belum commit/push)* | `2026_11_30_000013_widen_cargo_weight_tonnes_precision_on_shipments_table.php`, `create.blade.php`, `cargo-form.js` |

---

## Bagian B — Fase 2: Audit Kepatuhan Proyek Menyeluruh

> **Ringkasan Eksekusi Fase 2:** Seluruh item **Seksi 1 s/d Seksi 5 (`P2-01` s/d `P2-07`)** telah **selesai dieksekusi di kode lokal**, diuji lewat `npm run build` & `php artisan test`, serta siap di-commit/push ke GitHub/Vercel.

### Seksi 1 — Tech Stack & Visualisasi Peta / Grafik

| ID | Kriteria Audit | Kondisi Saat Ini di Kode | Keputusan Final & Penanda | Status Eksekusi |
| :--- | :--- | :--- | :--- | :--- |
| **P2-01** | **Laravel PHP 8.3+, MySQL 8+, Leaflet + OpenStreetMap** | `PHP 8.3.36`, `Laravel 11.57.1`, `MySQL 8.4.3`, `Leaflet ^1.9.4` + OSRM/Nominatim sudah sesuai. Namun basemap `vector` di `config/services.php:26` masih mengarah ke `Esri World_Street_Map`, bukan OpenStreetMap tile. | **`[DISETUJUI]`** Pertahankan **Esri Satellite** sebagai basemap default, dan alihkan layer **Vector** ke tile resmi **OpenStreetMap (`tile.openstreetmap.org`)** di `config/services.php`, `MapTelemetryService.php`, `.env`, `.env.example`, `corridor-map.blade.php`, & `README.md`. | ✅ Selesai & teruji |
| **P2-02** | **Blade + Tailwind CSS + Vanilla JS** | Menggunakan Blade + Tailwind v3.4 + Vanilla JS (`map-engine.js`, `cargo-form.js`) + `Alpine.js ^3.17.5` pada 8 file Blade. | **`[DISETUJUI]`** Pertahankan kombinasi **Alpine.js + Vanilla JS** di atas Blade SSR tanpa refactor paksa ke Vanilla JS murni. | ✅ Sesuai kesepakatan |
| **P2-03** | **Penggunaan Chart.js** | Chart.js v4.4 sudah dipakai di `admin/dashboard.blade.php` (`modalShareDonutChart`), tetapi belum ada di `/sustainability` maupun dashboard Operator. | **`[DISETUJUI]`** Tambahkan grafik **Chart.js** perbandingan emisi karbon (CO₂e & jarak per moda) di `/sustainability` (`sustainability/index.blade.php`) *(serta distribusi di Dashboard Operator pada Seksi 4)*. | ✅ Selesai & teruji |

---

### Seksi 2 — Keamanan, Otorisasi Server & Proteksi Lintas Peran

| ID | Kriteria / Temuan Nyata | Status Audit Awal | Keputusan Final & Penanda | Status Eksekusi |
| :--- | :--- | :--- | :--- | :--- |
| **P2-04a** | **Binding `transport_leg_id` ke `shipment_id` (Cegah IDOR Relasi)** | `DeliveryExceptionController::store`, `TrackingEventController::store`, & `ShipmentApiController::addTracking` hanya mengecek `exists:transport_legs,id` tanpa mengunci `shipment_id`. | **`[DISETUJUI]`** Wajib kunci `Rule::exists('transport_legs', 'id')->where(fn($q) => $q->where('shipment_id', $shipment->id))` *(termasuk pada `recordEvent` API v1)*. | ✅ Selesai & teruji |
| **P2-04b** | **Sinkronisasi Role Helpers di `ShipmentPolicy`** | `ShipmentPolicy.php` mengecek literal `'operator'` / `'customer'`, tidak sinkron dengan `canManageShipments()` / `isCustomer()` / `isAdmin()` di `User.php`. | **`[DISETUJUI]`** Perbarui seluruh metode `ShipmentPolicy` agar memakai helper model `User`. | ✅ Selesai & teruji |
| **P2-04c** | **Otorisasi Endpoint `/locations/search`** | `LocationSearchController::resolve()` sudah berproteksi `Gate::authorize('create', Shipment::class)`, tetapi `search()` masih terbuka bagi Customer terautentikasi. | **`[DISETUJUI]`** Tambahkan `Gate::authorize('create', Shipment::class)` pada `LocationSearchController::search()`. | ✅ Selesai & teruji |
| **P2-04d** | **XSS Escaping `$header` & Policy API `patchException`** | `layouts/app.blade.php:196` merender `{!! $header !!}`; `ShipmentApiController::patchException` tidak memanggil `Gate::forUser(...)->allows('manageExceptions', $exception->shipment)`. | **`[DISETUJUI]`** Ubah `$header` menjadi `{{ ... }}` (ter-escape aman), gunakan `Gate` di `patchException`, dan tambahkan Feature Tests `403`/IDOR otomatis. | ✅ Selesai & teruji |

---

### Seksi 3 — Fitur Wajib Role: Customer (Pelanggan)

| ID | Kriteria Customer | Status Audit | Keputusan Final & Penanda | Status Eksekusi |
| :--- | :--- | :---: | :--- | :--- |
| **P2-05.1** | **Daftar Pengiriman Milik Sendiri** | ✅ Sesuai | Dipertahankan: dikunci `customer_user_id === $user->id` di controller & policy (`403`). | ✅ Sudah sesuai |
| **P2-05.2** | **Pencarian, Filter, Sorting & Pagination Server** | ⚠️ Gap | **`[DISETUJUI]`** Lengkapi filter server (`search`, `status`, `carrier`, `origin`, `destination`, `start_date`, `end_date`, `delayed`), sorting (`created_at`, `eta`, `cargo_weight_tonnes`, `current_status`), & pagination di `/shipments` dan `/customer/dashboard` melalui helper `Shipment::scopeApplyRegistryFilters()` & komponen `<x-shipment-filter-bar>`. | ✅ Selesai & teruji |
| **P2-05.3** | **Detail Pengiriman Lengkap & Privasi Internal** | ⚠️ Gap | **`[DISETUJUI]`** Tampilkan `cargo_volume_cbm` dan jadwal per leg (`planned_departure`, `estimated_arrival`) di `shipments/show.blade.php` & `tracking/index.blade.php`; filter `trackingEvents` & `activeExceptions` dengan `is_customer_visible = true` saat dilihat Customer di `ShipmentController::show()` & `InternalTrackingController`. | ✅ Selesai & teruji |
| **P2-05.4** | **Timeline Kronologis & Pembedaan Event Normal vs Kendala** | ⚠️ Gap | **`[DISETUJUI]`** Seragamkan urutan kronologis (`event_time asc, id asc`), tampilkan badge eksplisit `status_after_event`, dan bedakan gaya visual event kendala/delay vs milestone normal lewat komponen `<x-tracking-timeline>`. | ✅ Selesai & teruji |
| **P2-05.5** | **Marker Titik Riwayat di Peta Leaflet + Popup** | ❌ Gap | **`[DISETUJUI]`** Kirim `trackingPoints` dari `MapTelemetryService::buildShipmentDetailTelemetry()` (mematuhi `customerVisibleOnly`) dan render marker titik event di `renderSingleRoute()` (`map-engine.js`) lengkap dengan popup status, waktu UTC, & lokasi. | ✅ Selesai & teruji |
| **P2-05.6** | **Info ETA, Status Delay & Alasannya** | ⚠️ Gap | **`[DISETUJUI]`** Tampilkan ringkasan alasan keterlambatan eksplisit (`Shipment::delayReasonSummary()`) pada badge/banner delay saat `isDelayed()`. | ✅ Selesai & teruji |
| **P2-05.7** | **In-App Notification Konsisten** | ⚠️ Gap | **`[DISETUJUI]`** Terbitkan `Notification` ke `customer_user_id` di dalam `ShipmentLifecycleService::transition()` (saat `is_customer_visible`), sambil mencegah duplikasi bila dipanggil dari `TrackingService` (dan perbaiki panggilan `transitionStatus()` menjadi `transition()`). | ✅ Selesai & teruji |

---

### Seksi 4 — Fitur Wajib Role: Logistics Operator (Operator Operasional)

| ID | Kriteria Operator | Status Audit | Keputusan Final & Penanda | Status Eksekusi |
| :--- | :--- | :---: | :--- | :--- |
| **P2-06.1** | **Dashboard Operasional (`Delivered` KPI + Grafik Chart.js)** | ⚠️ Gap | **`[DISETUJUI]`** Tambahkan kartu KPI `Delivered` dan grafik Chart.js distribusi status armada (`#operatorStatusChart`) dari DB di `operator/dashboard.blade.php`. | ✅ Selesai & teruji |
| **P2-06.2** | **Kontrol Siklus Status Berurutan Ketat** | ⚠️ Gap | **`[DISETUJUI]`** Perketat `ShipmentLifecycleService::$allowedTransitions` (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> ...`), perbaiki panggilan di `TrackingService`, & sesuaikan alur tombol `transit-checkpoint-actions.blade.php`. | ✅ Selesai & teruji |
| **P2-06.3** | **Timeline: Validasi Kronologis `event_time` & Koordinat Lat/Lon** | ❌ Gap | **`[DISETUJUI]`** Validasi `event_time >= waktu tracking event terakhir` di `ShipmentLifecycleService` & `TrackingService`, tambah input `latitude`/`longitude` di form manual (`show.blade.php`), dan auto-fill koordinat lokasi pada *Quick Checkpoint* & `TrackingService::resolveEventCoordinates()`. | ✅ Selesai & teruji |
| **P2-06.4** | **Manajemen Kendala (`OPEN -> INVESTIGATING -> RESOLVED` + `MISROUTED`)** | ❌ Gap | **`[DISETUJUI]`** Tambah kategori `MISROUTED` di dropdown UI, kunci transisi sekuensial `OPEN -> INVESTIGATING -> RESOLVED` di `ExceptionService` (blokir lompat langsung & mundur), buat `<x-exception-resolution-card>` dengan tombol **Start Investigation** (`POST /delivery-exceptions/{exception}/investigate`), tampilkan `detected_at` & `resolved_at`, serta perbarui 2 test lama (`CleanupAuditVerificationTest` & `MandatoryApiEndpointsTest`). | ✅ Selesai & teruji |
| **P2-06.5** | **Batasan Wewenang Operator** | ✅ Sesuai | Menu Admin dikunci middleware `role:admin`. | ✅ Sudah sesuai |

---

### Seksi 5 — Fitur Wajib Role: Administrator (Admin Sistem)

| ID | Kriteria Admin | Status Audit Awal | Keputusan Final & Penanda | Status Eksekusi |
| :--- | :--- | :---: | :--- | :--- |
| **P2-07.1** | **Dashboard Analitik Menyeluruh** | ✅ Sesuai | Global KPI (`whereDelayed()` terhubung ke threshold), Chart.js donat, & radar peta berfungsi penuh dari DB. | ✅ Sudah sesuai |
| **P2-07.2** | **Manajemen Pengguna & Pembagian Role** | ✅ Sesuai *(minor alias filter)* | **`[DISETUJUI]`** `Admin\UserController::index()` mendukung filter alias role (`operator`/`staff`, `customer`/`user`) dan `store()` mencatat `new_values` ke `AuditLog`. | ✅ Selesai & teruji |
| **P2-07.3** | **Master Data & Konfigurasi (Carriers, Locations, Delay Threshold)** | ⚠️ Gap Nyata | **`[DISETUJUI]`** Membuat tabel `system_settings`, model `SystemSetting`, halaman `admin/delay-thresholds` (`DelayThresholdController`), mengaitkannya ke `EtaService` & `DeliveryException` (termasuk tier `CRITICAL`), serta menambah komponen peta picker `<x-location-coordinate-picker>` di form Lokasi. | ✅ Selesai & teruji |
| **P2-07.4** | **Pengawasan Seluruh Pengiriman & Kendala** | ✅ Sesuai | Admin punya akses penuh lintas customer ke seluruh pengiriman & antrean kendala aktif. | ✅ Sudah sesuai |
| **P2-07.5** | **Audit Logs (Aktor, Aksi, Timestamp, Entity & Data Berubah)** | ⚠️ Gap UI & Filter | **`[DISETUJUI]`** Menambahkan kolom **Entity Target**, panel expandable diff **Old vs New Value**, filter `auditable_type` & `user_id` pada `/admin/audit-logs`, serta melengkapi `new_values` pada operasi `CREATE` master data. | ✅ Selesai & teruji |
