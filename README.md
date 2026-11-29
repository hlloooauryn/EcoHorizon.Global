# EcoHorizon Global
### Enterprise Multimodal Freight Visibility & Carbon Intelligence Platform
> *"Track Every Journey. Verify Every Milestone. Move Toward a Greener Future."*

[![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Carbon Standard](https://img.shields.io/badge/Carbon_Standard-GLEC_v3.0%20(ISO_14083)-0284C7?style=for-the-badge)](docs/ARCHITECTURE.md)
[![Localization](https://img.shields.io/badge/i18n-English%20%7C%20Bahasa%20Indonesia-0F172A?style=for-the-badge)](lang)

---

## 📋 Daftar Isi (Table of Contents)

1. [Executive Summary & Project Identity](#1-executive-summary--project-identity)
2. [Key Platform Features & Innovations](#2-key-platform-features--innovations)
3. [Technology Stack & System Architecture](#3-technology-stack--system-architecture)
4. [Brand Design System & Color Palette](#4-brand-design-system--color-palette)
5. [Database Seeding & Role Governance](#5-database-seeding--role-governance)
6. [Reference Multimodal Scenarios](#6-reference-multimodal-scenarios)
7. [Installation & Execution Guide](#7-installation--execution-guide)
8. [Automated Test Suite](#8-automated-test-suite)
9. [REST API Documentation & OpenAPI Reference](#9-rest-api-documentation--openapi-reference)
10. [Technical Documentation Index & Architecture Reference](#10-technical-documentation-index--architecture-reference)

---

## 1. Executive Summary & Project Identity

**EcoHorizon Global** adalah platform *enterprise-grade web application* untuk visibilitas kargo dan pelacakan pengiriman multimodal global (*global multimodal freight visibility and carbon accounting platform*). Platform ini mengatasi titik buta (*visibility blindspots*) pada rantai pasok logistik internasional lintas koridor **Laut (*Ocean*)**, **Darat (*Overland*)**, dan **Udara (*Air*)** sekaligus menanamkan kalkulasi jejak karbon terakreditasi (**GLEC Framework v3.0 / ISO 14083**) secara *real-time*.

Berbeda dari aplikasi pelacakan kurir ritel biasa, EcoHorizon Global dirancang khusus untuk memodelkan realitas operasional kargo komersial internasional:

* **True Multimodal Journeys**: Mengelola rangkaian kaki rute pengiriman (*sequential transport legs*) dengan pergantian armada, operator pengangkut (*carriers*), dan terminal transit (*transshipment hubs*).
* **Contractual Service Levels**: Pembagian tegas antara cakupan layanan kargo komersial:
  * **Door-to-Port Delivery**: Penjemputan dari pintu gudang pengirim hingga penyerahan di terminal kedatangan pelabuhan/bandara tujuan.
  * **Port-to-Port Freight**: Pengangkutan terminal-ke-terminal langsung antarpelabuhan internasional.
  * **B2B / Warehouse Delivery**: Pengiriman langsung ke pusat distribusi/gudang enterprise dengan verifikasi tanda terima dok (*dock receipt*) dan tanda tangan petugas (*receiving officer*).
* **Terminal Handover Protection**: Mencegah klaim pengiriman prematur (*false delivery claims*) saat kargo baru tiba di pelabuhan/terminal perantara.
* **Auditable Carbon Intelligence**: Menghitung emisi gas rumah kaca ($\text{kg CO}_2\text{e}$) per leg pengiriman secara transparan berbasis metodologi **GLEC Framework v3.0**.
* **Proactive Exception Watch**: Mendeteksi dan mencatat anomali cuaca ekstrim, pengalihan rute maritim, pemeriksaan bea cukai (*customs hold*), dan estimasi deviasi waktu tiba (*ETA delays*).
* **Bilingual Localization (i18n)**: Dukungan penuh dua bahasa (**English & Bahasa Indonesia**) yang tersinkronisasi di seluruh portal publik dan internal.

---

## 2. Key Platform Features & Innovations

### 🛰️ Interactive Global Corridor & Hybrid GIS Routing Engine
* **Multi-Basemap Satelit & OpenStreetMap**: Mendukung **Esri World Imagery + Reference Labels**, **Google Satellite Hybrid**, dan **OpenStreetMap Standard Vector** melalui pengalih basemap terpadu di sudut peta.
* **Mesin Rute Geospasial Hibrida (*RouteGeometryService*)**:
  * **Jalur Darat Nyata (OSRM + Cache)**: Menggunakan OSRM driving route API yang di-*cache* persisten dengan fallback koridor jalan raya regional agar garis rute mengikuti jalan darat nyata.
  * **Graf Pelayaran Maritim Global (*Dijkstra Sea-Lane Waypoints*)**: Menghubungkan simpul selat & terusan strategis dunia (Selat Malaka, Suez, Bab-el-Mandeb, Gibraltar, Tanjung Harapan, Terusan Panama, Samudra Pasifik) sehingga rute laut tidak memotong benua.
  * **Pemisahan Antimeridian ($\pm 180^\circ$)**: Memecah segmen lintas Samudra Pasifik secara matematis agar garis tidak memanjang horizontal melintasi peta dunia.
* **Kontrol Gestur Trackpad Lengkap**: Mendukung **geser/pan dua jari (*two-finger swipe*)** serta **zoom cubit (*two-finger pinch-to-zoom*)** secara halus tanpa mengganggu gulir halaman utama.
* **Ikon Simpul Spesifik & Callout Exception Interaktif**: Membedakan simpul Asal (**O**), Tujuan (**Bendera/Centang/Peringatan**), Transit Hub (**T**), dan titik **Exception** lengkap dengan detail kategori, tingkat keparahan, dampak ETA, dan aksi mitigasi langsung pada *popup* peta.

### 📊 Modal Share & Freight Lanes Analytics
* **Diagram Donut Distribusi Jalur**: Visualisasi proporsi kargo laut, udara, dan darat dengan palet warna lembut (*Sky Blue*, *Lavender*, *Sage Green*).
* **Metrik Segmen & Jarak**: Total segmen aktif, persentase pangsa moda, dan akumulasi jarak tempuh koridor logistik.
* **Pencarian Instan Konsinyasi**: Filter teks responsif di sisi klien (*client-side live filter*) untuk melacak referensi pengiriman, pengangkut, dan kota rute secara instan.

### 🌿 Smart Shipping Strategy, Sustainability Tiers & Estimator
* **Tiga Pilihan Tingkat Layanan**: *Green Eco* (prioritas emisi terendah via laut/kereta), *Balanced* (keseimbangan seimbang waktu dan jejak karbon), dan *Express Air* (kecepatan maksimal via kargo udara dengan premium tarif karbon).
* **Live Carbon & Rate Estimator**: Perhitungan estimasi emisi gas rumah kaca GLEC dan biaya kirim secara dinamis (*real-time Great-Circle Haversine calculation*) di formulir pengiriman sebelum kargo dibuat.
* **Special Handling Warnings**: Label peringatan penanganan kargo internasional (*Fragile / Barang Pecah Belah, Keep Dry / Hindari Basah, This Way Up / Posisi Atas, Temperature Controlled, Do Not Stack*).

### 📦 Itemized Cargo Manifest & Sub-Package Search
* **Multi-Package Breakdown**: Setiap konsinyasi kargo dapat mencatat daftar komoditas paket anak (*child package items*) lengkap dengan kuantitas, berat individual, dimensi, dan kode HS (*Harmonized System*).
* **Cross-Item Tracking Search**: Konsol pelacakan publik dan internal dapat mencari kargo berdasarkan nama komoditas atau kode HS barang di dalam manifest, memetakan langsung ke nomor resi master (*Parent Master Shipment*).

### 🗄️ System Audit Trail & Master Governance
* **Governance & Audit Logs**: Panel khusus Administrator (`/admin/audit-logs`) yang menyajikan statistik integritas basis data secara agregat, jejak audit aktivitas pengguna & perubahan data, serta pengelolaan master **Carriers**, **Locations**, dan **Carbon Emission Factors**.

### 🌐 Dual-Language Support (EN ↔ ID)
* Peralihan bahasa instan antara **English** dan **Bahasa Indonesia** melalui 1 kontrol sakelar bahasa terpadu pada bilah navigasi atas setiap tata letak.
* Penyimpanan preferensi pengguna secara persisten melalui *session*, *encrypted cookie*, dan parameter URL `?lang=`.
* Cakupan terjemahan 100% tersinkronisasi antara antarmuka Blade, kontroler, ekspor CSV, komponen peta GIS, serta kamus `lang/en.json` & `lang/id.json`.

---

## 3. Technology Stack & System Architecture

| Komponen | Teknologi | Keterangan |
| :--- | :--- | :--- |
| **Backend Framework** | [Laravel 11.x](https://laravel.com) | Arsitektur modern PHP 8.3+ dengan Controller-Service Pattern |
| **Frontend UI Engine** | Blade + [Tailwind CSS 3.4](https://tailwindcss.com) + Vanilla JS / Alpine.js | Antarmuka bersih, responsif, dan terpadu |
| **Asset Bundler** | [Vite 6.x](https://vitejs.dev) | Kompilasi aset frontend dan bundel Leaflet lokal |
| **Geospatial GIS** | [Leaflet.js](https://leafletjs.com), Esri/Google/OpenStreetMap Tiles, & OSRM | Pemetaan koridor satelit/OSM, Dijkstra sea-lanes, dan antimeridian split |
| **Data Visualizations** | [Chart.js 4.4](https://www.chartjs.org) | Visualisasi distribusi moda transportasi dan analitik emisi GLEC |
| **Database Support** | MySQL 8.x / SQLite 3 | Dukungan database relasional lintas lingkungan |
| **API Authentication**| Laravel Sanctum | Pengamanan token Bearer dengan RBAC ketat (`customer` lock pada registrasi publik) |
| **Weather Telemetry** | [Open-Meteo API](https://open-meteo.com) | Integrasi cuaca maritim & pelabuhan dengan persistent cache & fallback |
| **Automated Testing** | PHPUnit 11 | Pengujian otomatis menyeluruh (Unit, Feature, RBAC Security, GIS Routing, State Machine, REST API, i18n) |

---

## 4. Brand Design System & Color Palette

Platform menggunakan palet warna laut dan lingkungan (*oceanic & eco-stewardship palette*) yang modern dan elegan:

* **Warna Utama Brand**:
  * 🌊 **Sky Blue** (`#0284C7` / `#38BDF8`): Tombol aksi utama, tab navigasi aktif, dan jalur pengangkutan laut.
  * 🌿 **Teal Oceanic** (`#14B8A6` / `#0D9488`): Elemen keberlanjutan, metrik jejak karbon, dan audit emisi GLEC.
  * 🍃 **Emerald Green** (`#10B981` / `#34D399`): Status delivered, validasi penerimaan kargo, dan tingkat kepatuhan on-time.
* **Warna Netral Modern**:
  * **Slate Page Background**: `#F8FAFC`
  * **Deep Space Navy**: `#08162b` (Latar belakang kanvas satelit Leaflet)
  * **Dark Slate Heading**: `#0F172A`
  * **Subtle Slate Gray**: `#64748B` & `#E2E8F0`
* **Warna Status & Peringatan**:
  * 🚚 **Amber Transport**: `#F59E0B` (Perjalanan darat, penundaan jadwal transit)
  * ✈️ **Radiant Pink**: `#EC4899` (Penerbangan kargo udara / air cargo)
  * ⚠️ **Alert Red**: `#EF4444` (Kendala kritis, rute dialihkan, pemeriksaan dokumen bea cukai)

---

## 5. Database Seeding & Role Governance

Platform menerapkan pemisahan tegas otorisasi berbasis peran (*Role-Based Access Control*) serta pemisahan skema *seeding*:

| Peran (Role) | Rute Dashboard Utama | Cakupan Wewenang |
| :--- | :--- | :--- |
| **Administrator** | `/admin/dashboard` | Tata kelola sistem: manajemen pengguna & peran, master data Carriers (`/admin/carriers`), Locations (`/admin/locations`), Faktor Emisi GLEC (`/admin/emission-factors`), Audit Log (`/admin/audit-logs`), serta radar konsinyasi global. |
| **Logistics Operator** | `/operator/dashboard` | Operasional *dispatch*: pembuatan & pembaruan konsinyasi, pembaruan segmen transportasi (*transport legs*), pencatatan milestone pelacakan, penanganan/resolusi kendala (*exceptions*), verifikasi *delivery confirmation*, & ekspor laporan SLA (`/operator/reports`). |
| **Customer** | `/customer/dashboard` | Portal pelanggan terisolasi: pemantauan kargo milik akunnya sendiri (*My Freight Radar*), analitik ESG karbon akun pribadi (`/sustainability`), & pernyataan emisi karbon (`/customer/reports`). |

* **`MasterReferenceSeeder`**: Selalu aman dijalankan di semua lingkungan (*production-safe*) untuk mengisi tabel referensi inti (`CarbonEmissionFactor`, `ServiceLevel`, `Carrier`, `Location`).
* **`DemoSampleSeeder`**: Otomatis dijalankan **hanya pada lingkungan `local` atau `testing`** untuk menyediakan pengguna pengembangan (dengan kata sandi dari `SAMPLE_USER_PASSWORD` di `.env`) serta contoh konsinyasi multimoda. Akun produksi pertama kali dapat dibuat atau dikonfigurasi secara aman oleh administrator sistem.

---

## 6. Reference Multimodal Scenarios

Pada lingkungan pengembangan lokal (`local`/`testing`), `DemoSampleSeeder` menyertakan konsinyasi multimoda berikut untuk memverifikasi pelacakan rute laut, udara, darat, dan resolusi kendala:

### 1. `EHG-20261029-JKTMUC` — Multimodal B2B Warehouse Journey
* **Rute Perjalanan**: Cikarang GIIC Industrial Park (Indonesia) $\rightarrow$ Tanjung Priok $\rightarrow$ Port of Rotterdam $\rightarrow$ Munich Distribution Center (Germany).
* **Moda Multimodal**: Darat (Truk Kontainer) $\rightarrow$ Laut (Kapal Kontainer) $\rightarrow$ Udara (Kargo Udara Changi ke Frankfurt) $\rightarrow$ Darat (Kereta Rel Listrik/Truk).
* **Status Berjalan**: `IN_TRANSIT` melintasi koridor laut Samudra Hindia dan transit bandara.
* **Sorotan Utama**: Akumulasi perhitungan jejak karbon GLEC di setiap segmen dan pergantian titik transfer antarmoda.

### 2. `EHG-20261029-SHARTM` — Port-to-Port Maritime Exception
* **Rute Perjalanan**: Pelabuhan Shanghai (China) $\rightarrow$ Pelabuhan Rotterdam (Belanda).
* **Moda Transportasi**: Laut (*Ultra Large Container Vessel*).
* **Status Berjalan**: `IN_TRANSIT` dengan status exception aktif tingkat tinggi (*Weather Disruption & Cape of Good Hope Rerouting* +120 jam ETA).
* **Sorotan Utama**: Simulasi pengalihan rute badai laut, pelacakan deviasi waktu tiba, dan konsol resolusi operator.

### 3. `EHG-20261029-SUBB2B` — Trans-Java B2B Delivery (Delivered)
* **Rute Perjalanan**: Kawasan Industri Rungkut Surabaya $\rightarrow$ Pusat Logistik Jababeka Cikarang Barat.
* **Moda Transportasi**: Darat (*Heavy Articulated Electric Truck*).
* **Status Berjalan**: `DELIVERED` dengan bukti tanda terima dok terverifikasi (`#DC-JKT-88291`) dan konfirmasi petugas penerima (`Agus Setiawan`).
* **Sorotan Utama**: Penegakan validasi dokumen serah terima gudang B2B wajib (*mandatory receiving officer confirmation*).

### 4. `EHG-20261029-HNDLAX` — Transpacific Air Cargo with Customs Hold
* **Rute Perjalanan**: Bandara Internasional Tokyo Haneda (Jepang) $\rightarrow$ Bandara Internasional Los Angeles (AS).
* **Moda Transportasi**: Udara (*Dedicated Cargo Jetliner B777F*).
* **Status Berjalan**: `CUSTOMS_CLEARANCE` dengan peringatan pemeriksaan kepabeanan (*Customs Documentation Audit* +36 jam).
* **Sorotan Utama**: Kalkulasi faktor emisi penerbangan udara dan alur siklus inspeksi terminal bandara.

---

## 7. Installation & Execution Guide

### Persyaratan Sistem (Prerequisites)
* **PHP**: `^8.2` atau `^8.3` (ekstensi: `pdo`, `mbstring`, `openssl`, `curl`, `zip` aktif)
* **Composer**: `^2.2`
* **Node.js & NPM**: Node `^18.x`, `^20.x`, atau `^22.x`
* **Database**: MySQL 8.x (Laragon / XAMPP) atau SQLite 3

---

### Metode A: Instalasi Cepat dengan SQLite (Pengembangan Lokal)

```bash
# 1. Masuk ke direktori proyek
cd "EcoHorizon Global"

# 2. Salin file environment dan lengkapi variabel konfigurasi (.env)
cp .env.example .env

# 3. Pasang dependensi PHP melalui Composer
composer install

# 4. Buat kunci enkripsi aplikasi
php artisan key:generate

# 5. Buat file database SQLite lokal
touch database/database.sqlite

# 6. Jalankan migrasi tabel dan seeding data referensi (serta sampel lokal di env local)
php artisan migrate:fresh --seed

# 7. Pasang dependensi Node dan kompilasi aset frontend (Vite)
npm install
npm run build

# 8. Jalankan development server lokal
php artisan serve
```
Buka peramban Anda di **[http://localhost:8000](http://localhost:8000)**.

---

### Metode B: Konfigurasi dengan Laragon / MySQL

1. Pastikan servis **MySQL** telah berjalan di Laragon atau XAMPP.
2. Buat database baru melalui HeidiSQL, phpMyAdmin, atau terminal:
   ```sql
   CREATE DATABASE ecohorizon_global CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Sesuaikan konfigurasi database pada file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ecohorizon_global
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Eksekusi migrasi database dan pengisian data:
   ```bash
   php artisan migrate:fresh --seed
   ```
5. Kompilasi aset frontend dan aktifkan server:
   ```bash
   npm run build
   php artisan serve
   ```

---

## 8. Automated Test Suite

EcoHorizon Global dilengkapi rangkaian pengujian otomatis komprehensif untuk memverifikasi keandalan sistem, isolasi peran, hingga integritas rute geospasial:

* **Role & Security Authorization**: Penegakan hak akses antar peran pengguna (*Administrator, Logistics Operator, Customer*), penguncian registrasi API publik ke peran `customer`, serta isolasi data laporan dan keberlanjutan.
* **Language Switcher & Bilingual Integrity (i18n)**: Perpindahan EN $\leftrightarrow$ ID, persistensi sesi/cookie, dan sinkronisasi 100% kamus `lang/en.json` & `lang/id.json`.
* **Shipment Lifecycle State Machine & ExceptionService**: Validasi transisi status konsinyasi, proteksi terminal kedatangan, dan sinkronisasi resolusi exception antara kanal Web & API.
* **B2B Delivery Constraints**: Penegakan verifikasi dokumen dan nama penerima dok saat status `DELIVERED`.
* **Carbon Intelligence & Hybrid GIS Routing**: Akurasi rumus emisi GLEC v3.0, OSRM & Maritime Sea-Lane Graph, pemecahan segmen antimeridian ($\pm 180^\circ$), serta metrik agregat dashboard Admin & Operator.
* **Sanctum REST API**: Pengujian token Bearer publik, terautentikasi, dan pembatasan RBAC.

Jalankan seluruh pengujian menggunakan perintah Laravel Artisan:
```bash
php artisan test
```

---

## 9. REST API Documentation & OpenAPI Reference

Platform menyediakan antarmuka REST API yang diamankan oleh Laravel Sanctum:

### Endpoint Inti (/api/...)
* `POST /api/register`: Pendaftaran mandiri akun pelanggan baru (server mengunci `role = customer`).
* `POST /api/login`: Autentikasi kredensial dan penerbitan Sanctum Bearer Token.
* `POST /api/logout`: Pencabutan token sesi aktif.
* `GET /api/user`: Menampilkan profil lengkap pengguna terautentikasi.
* `GET /api/shipments`: Menampilkan daftar konsinyasi kargo (filter status, pagination).
* `POST /api/shipments`: Pembuatan pengiriman kargo baru beserta item manifests.
* `GET /api/shipments/{id}`: Menampilkan detail dossier pengiriman (dapat diakses via ID numerik maupun nomor resi tracking).
* `PUT /api/shipments/{id}`: Pembaruan data konsinyasi dan deskripsi kargo.
* `DELETE /api/shipments/{id}`: Penghapusan aman kargo yang belum transit.
* `GET /api/shipments/{id}/tracking`: Mengambil riwayat kronologis milestone pergerakan kargo.
* `POST /api/shipments/{id}/tracking`: Menambahkan event tracking baru oleh operator.
* `GET /api/carriers` & `POST /api/carriers`: Registri perusahaan pengangkut logistik (admin only untuk POST).
* `GET /api/locations` & `POST /api/locations`: Registri simpul pelabuhan/bandara/terminal dunia.
* `GET /api/shipments/{id}/exceptions`: Daftar disrupsi operasional pada konsinyasi.
* `POST /api/shipments/{id}/exceptions`: Pencatatan exception baru dengan penentuan otomatis tingkat keparahan (*severity*: 0–6j LOW, 6–24j MEDIUM, >24j HIGH).
* `PATCH /api/exceptions/{id}`: Resolusi exception operasional (`OPEN` $\rightarrow$ `INVESTIGATING` $\rightarrow$ `RESOLVED`).

### Endpoint Tambahan API v1 (/api/v1/...)
* `GET /api/v1/track/{tracking_number}`: Sanitized public tracking data untuk pencarian publik tanpa autentikasi.
* `GET /api/v1/shipments/{tracking_number}/emissions`: Analisis rincian emisi gas rumah kaca GLEC v3.0 per leg pengiriman.
* `GET /api/v1/reference/service-levels`: Daftar tingkat layanan kargo (`DOOR_TO_PORT`, `PORT_TO_PORT`, `B2B`).

Koleksi Postman siap pakai telah disediakan pada direktori root proyek:
📄 `ecohorizon_postman_collection.json`

---

## 10. Technical Documentation Index & Architecture Reference

Dokumentasi arsitektur dan teknis mendalam tersedia pada folder `docs/`:

* 📊 **[docs/ERD.md](docs/ERD.md)**: Diagram Entity-Relationship berbasis Mermaid yang merinci relasi dan kardinalitas antar 13 entitas basis data.
* 📖 **[docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md)**: Kamus data lengkap kolom per kolom untuk seluruh 13 tabel basis data.
* 🏛️ **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)**: Diagram State Machine transisi status pengiriman, Service Layer architecture, formula perhitungan emisi GLEC v3.0, dan rancangan arsitektur sistem.
* 📋 **[docs/temuan.md](docs/temuan.md)**: Catatan audit teknis lengkap, kriteria standar kualitas, serta keputusan refaktor terverifikasi.

---

* **Platform**: EcoHorizon Global — Enterprise Multimodal Freight Visibility & Carbon Accounting Platform
* **Tahun Rilis**: 2026
* **Lisensi**: MIT License
