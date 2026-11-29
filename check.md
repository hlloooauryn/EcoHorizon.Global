# Audit Pra-Hosting, Migrasi MySQL, & Kesiapan Deploy Vercel (`EcoHorizon Global`)

Dokumen ini mencatat seluruh hasil audit keamanan, pembersihan kode tidak terpakai, penyesuaian MySQL, dan konfigurasi deploy **Vercel (`vercel-php`)** berdasarkan kesepakatan diskusi `/grill-me` dan `/plan`.

---

## 1. Keputusan Arsitektur yang Disepakati (`/grill-me`)

| ID | Topik Keputusan | Pilihan Disetujui | Status |
| :--- | :--- | :--- | :--- |
| **C-01** | **Strategi Database MySQL** | Mendukung **MySQL Laragon** (`ecohorizon_global`) di lokal sekaligus siap **SSL Cloud MySQL** (`TiDB Cloud` / `Aiven MySQL`) untuk Vercel; PHPUnit tetap memakai SQLite `:memory:`. | `[DISETUJUI & SELESAI]` |
| **C-02** | **Akun Admin & Data Awal Produksi** | Produksi mengisi `MasterReferenceSeeder` + **1 Akun Admin awal** secara aman lewat `INITIAL_ADMIN_EMAIL` & `INITIAL_ADMIN_PASSWORD` (`php artisan ecohorizon:ensure-admin`), plus sakelar opsional `SEED_DEMO_ON_EMPTY=true` bila butuh data demo. | `[DISETUJUI & SELESAI]` |
| **C-03** | **Platform Deploy Online** | **Vercel** tanpa Docker menggunakan runtime `vercel-php@0.9.0`, build aset Vite (`npm run build`), dan pengalihan disk tulis sementara ke `/tmp/storage`. | `[DISETUJUI & SELESAI]` |
| **C-04** | **Dokumentasi & Pembersihan Repo** | Mempertahankan `docs/` & `ecohorizon_postman_collection.json` di GitHub, namun mengecualikannya dari runtime Vercel lewat `.vercelignore` agar bundle serverless jauh di bawah 250 MB. | `[DISETUJUI & SELESAI]` |

---

## 2. Daftar Temuan & Perbaikan yang Sudah Diterapkan

| # | Kategori | Temuan Awal di Kodebase | Tindakan Perbaikan | File Terkait |
| :--- | :--- | :--- | :--- | :--- |
| **1** | **Vercel Entry & Build** | Belum ada entry serverless PHP dan aturan aset Vite di Vercel (`public/index.php` juga tidak boleh terekspos sebagai static directory index). | Membuat `vercel.json` (`vercel-php@0.9.0`, `outputDirectory: .vercel_static` berisi salinan aset statis tanpa `public/index.php`), `api/index.php` (normalisasi `SCRIPT_NAME`/`PHP_SELF` + redam warning PHP 8.5), dan `.vercelignore`. | `vercel.json`, `api/index.php`, `.vercelignore` |
| **2** | **Disk Read-Only Vercel** | Laravel butuh folder tulis `storage/` untuk view & cache Blade, sedangkan disk Vercel read-only. | Saat mendeteksi env `VERCEL`, `storagePath` otomatis diarahkan ke `/tmp/storage` lengkap dengan subdirektorinya. | `bootstrap/app.php` |
| **3** | **Privasi DB & Secret Git** | File lokal `database/*.sqlite*` berisiko terikut ke GitHub dan key sensitif `.env.example` perlu tetap disamarkan. | Menambah `/database/*.sqlite*` ke `.gitignore` dan `.vercelignore`; memperbarui `.env.example` dengan template MySQL + `MYSQL_ATTR_SSL_CA` & `INITIAL_ADMIN_*` kosong. | `.gitignore`, `.env.example` |
| **4** | **Admin Bootstrap Produksi** | `DatabaseSeeder` di mode `production` sebelumnya tidak membuat akun Admin sama sekali. | Membuat command `ecohorizon:ensure-admin` dan menyambungkannya ke `DatabaseSeeder` saat admin belum ada & env terisi. | `app/Console/Commands/EnsureAdminUserCommand.php`, `database/seeders/DatabaseSeeder.php` |
| **5** | **Query Mubazir & Lock Edit** | `ShipmentController::edit()` memuat 4 query tabel yang tidak dipakai di view, serta URL `/shipments/{id}/edit` dan `PUT` masih bisa diakses walau status sudah `DELIVERED`/`CANCELLED`. | Menghapus 4 query tak terpakai, menambahkan blokir status `DELIVERED`/`CANCELLED` di `edit()` & `update()`, dan membersihkan sisa validasi usang (`green_eco`, `express_air`). | `app/Http/Controllers/ShipmentController.php` |
| **6** | **Validasi IDOR & Tipe REST API** | `ShipmentApiController::addException()` tidak mengecek kepemilikan `transport_leg_id`, dan `storeLocation()` belum membatasi `type`. | Menambahkan rule `Rule::exists` terikat `shipment_id` pada `addException()` dan validasi `in:seaport,airport,warehouse,inland_hub,distribution_center` pada `storeLocation()`. | `app/Http/Controllers/Api/V1/ShipmentApiController.php` |
| **7** | **Rate Limiting (Anti-Spam)** | Rute login, register, tracking search, dan proxy Geoapify belum dibatasi *throttle*. | Memasang `throttle` pada `/login`, `/register`, `/track-search`, `/locations/search`, `/locations/resolve`, serta `/api/(v1/)auth/*`. | `routes/web.php`, `routes/api.php` |

---

## 3. Panduan Langkah Praktis Pindah ke MySQL Lokal (Laragon + phpMyAdmin)

1. Nyalakan **Apache & MySQL** di Laragon (*Start All*).
2. Buka **phpMyAdmin** → klik **New** → buat database kosong **`ecohorizon_global`** → **Create**.
3. Ubah bagian database di `.env` laptop Anda:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ecohorizon_global
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Jalankan perintah berikut di terminal proyek:
   ```bash
   php artisan migrate --seed
   ```
5. Selesai — seluruh tabel dan data awal langsung terisi ke MySQL lokal.

---

## 4. Panduan Langkah Praktis Deploy ke Vercel + Cloud MySQL

1. **Buat 1 Database MySQL Cloud Gratis** (mis. **TiDB Cloud Serverless** atau **Aiven Free MySQL**) dan catat `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
2. **Push Proyek ke GitHub** *(pastikan file `.env` tidak pernah ikut ter-upload)*.
3. **Import Project di Vercel:**
   - Buka [vercel.com](https://vercel.com) → **Add New Project** → pilih repository GitHub Anda.
   - Tambahkan **Environment Variables** berikut di pengaturan Project Vercel:
     - `APP_KEY` *(salin dari `php artisan key:generate --show`)*
     - `APP_URL=https://nama-project-anda.vercel.app`
     - `DB_CONNECTION=mysql`
     - `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` *(dari Cloud MySQL)*
     - `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt` *(jika provider mewajibkan SSL)*
     - `GEOAPIFY_API_KEY` *(kunci Geoapify Anda)*
     - `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_EMAIL`, `INITIAL_ADMIN_PASSWORD` *(kredensial Admin pilihan Anda sendiri)*
   - Klik **Deploy**.
4. **Jalankan Migrasi Tabel ke Cloud MySQL Sekali Saja dari Terminal Laptop:**
   *(Sementara arahkan env koneksi `DB_*` atau jalankan dengan env database cloud)*:
   ```bash
   php artisan migrate --seed --force
   php artisan ecohorizon:ensure-admin
   ```
5. Buka URL Vercel Anda (`https://nama-project-anda.vercel.app`) dan masuk sebagai Admin dengan email & password dari langkah #3.
