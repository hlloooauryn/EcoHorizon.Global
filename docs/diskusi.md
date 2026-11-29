# Catatan Master Diskusi & Kesepakatan Arsitektur — EcoHorizon Global

Dokumen ini adalah **Single Source of Truth** yang menyatukan seluruh riwayat diskusi, wawancara teknis `/grill-me`, serta keputusan arsitektur yang telah disepakati dan dikunci secara bertahap dalam pengembangan sistem **EcoHorizon Global**.

---

## 1. Aturan Dasar & Standar Pelaksanaan Proyek (AGENTS.md)

* **Identitas & Brand**: Wajib menggunakan nama resmi **`EcoHorizon Global`** (*Enterprise Multimodal Freight Visibility & Verified GLEC Framework Carbon Accounting ISO 14083*).
* **Golden Reference (Admin UI/UX)**: Portal Administrator (`/admin/*`) berstatus **100% TERKUNCI** sebagai tolok ukur utama desain, tata letak, dan alur visual.
* **Keselarasan Operator & Customer**: Tampilan Operator (`/operator/*`) dan Customer (`/customer/*`) wajib diselaraskan dengan standar estetika, metrik KPI, palet warna, dan kartu grid yang setara dengan Admin.
* **Protokol Diskusi & Izin Kerja**: Setiap modifikasi wajib melalui konfirmasi `/grill-me` dan perencanaan tertulis. Dilarang mengubah basis kode sebelum mendapatkan persetujuan pengguna.
* **Standar Lokalisasi (Bilingual)**:
  * Default bahasa: Bahasa Inggris (`en`).
  * Bahasa pendukung: Bahasa Indonesia (`id`).
  * Semua label dan teks wajib terdaftar di `lang/en.json` dan `lang/id.json`.
* **Protokol Verifikasi Mutlak**: Setiap tugas wajib memverifikasi `npm run build`, `php artisan optimize:clear`, dan automated test `php artisan test` dengan status **100% PASS**.

---

## 2. Riwayat Diskusi 1: Otomatisasi Formulir Pengiriman Baru & Spesifikasi Kargo

* **Tingkat Layanan (Service Level Agreement)**:
  * *Pengiriman Gudang B2B (Warehouse-to-Warehouse)*: Menghasilkan rute lengkap dari first-mile darat, main-haul (laut/udara), hingga last-mile darat ke gudang penerima.
  * *Door-to-Port & Port-to-Port*: Membatasi tahapan transit terminal sesuai kesepakatan kontrak pengangkutan.
* **Penugasan Akun Pelanggan vs Pengirim/Penerima**:
  * Akun Pelanggan (*Customer Account*): Perusahaan penanggung jawab kontrak / pemilik akses visibilitas kargo di portal klien.
  * Pengirim (*Shipper*) & Penerima (*Consignee*): Pihak fisik lokasi muat dan bongkar di lapangan.
* **Awalan Nomor HP Internasional**: Penyediaan pemilih kode panggilan negara (dial code picker) pada nomor telepon kontak pengirim dan penerima.
* **Estimasi Waktu Tiba (Target ETA)**: Input target kedatangan berbasis kontrak yang secara dinamis disandingkan dengan kalkulasi live transit GPS/AIS di sistem.
* **Spesifikasi Kargo & Penanganan Khusus**: Input deskripsi komoditas, volume (CBM), berat metrik ton (basis kalkulasi emisi karbon GLEC v3.0), jumlah & jenis kemasan, serta penanda penanganan internasional (*Fragile, Keep Dry, This Way Up, Temperature Controlled, Do Not Stack*).

---

## 3. Riwayat Diskusi 2: Filter Cepat Konsol Pelacakan (Recent, Hot, & Riwayat Saya)

* **Pills Filter Cepat di Bilah Pelacakan**:
  * `Semua Kargo`: Menampilkan keseluruhan inventaris kargo aktif.
  * `🔥 Hot & Disrupsi`: Menampilkan kargo yang sedang mengalami kendala cuaca, pabean, atau keterlambatan jadwal (*Delayed / Critical Exception*).
  * `⚡ Aktif Terbaru`: Menampilkan kargo yang sedang aktif bergerak dalam status `IN_TRANSIT`.
  * `⏱️ Riwayat Saya`: Menampilkan daftar kargo yang baru saja dicari atau dilacak oleh sesi pengguna saat ini (*session/cookie-based tracking history*).
* **Manajemen Riwayat**: Tombol interaktif `Hapus Riwayat` untuk membersihkan cache penelusuran pribadi pengguna dengan aman.

---

## 4. Riwayat Diskusi 3: Penyelarasan Layout Peta & Header Dasbor (Operator & Customer)

* **Layout Grid 2 Kolom Seimbang**:
  * Kolom Kiri (8/12 lebar): Peta Interaktif Global dengan canvas dipertinggi menjadi **580px (`min-h-[580px]`)** berbentuk petak luas memanjang ke bawah.
  * Kolom Kanan (4/12 lebar): Panel operasional berimbang dengan tinggi sejajar 580px:
    * Pada Operator: Panel *"Antrean Kendala & Dispatch Prioritas"* (kargo delayed / tindakan segera).
    * Pada Customer: Panel *"Kargo Aktif & Notifikasi Saya"*.
* **Penataan Header 2-Baris Memanjang ke Samping**:
  * **Baris 1**: Judul `Koridor Kargo Multimoda & Pelacakan Waktu Nyata` membentang bebas 100% horizontal di sisi kiri (tanpa patah/terhimpit). Sisi kanan memuat tombol switcher basemap (`🛰️ Satellite`, `🗺️ Vector`) dan tombol view (`Fit Network` / `Fit My Routes`).
  * **Baris 2**: Sub-deskripsi koridor kargo membentang di kiri, berdampingan sejajar dengan deretan pil filter status peta (`Semua`, `Dalam Perjalanan`, `Terkirim`, `Terlambat`) di sisi kanan.
* **Legenda Minimalis Mode Koridor**:
  * Menghilangkan kotak teks panjang di pojok kiri bawah peta.
  * Digantikan dengan **4 bulatan warna minimalis berpendar**:
    * 🔵 **Biru**: Muatan Laut (*Sea Freight*)
    * 🌸 **Pink**: Kargo Udara (*Air Cargo*)
    * 🟠 **Oranye**: Transit Darat (*Land Transit*)
    * 🟢 **Hijau**: Terkirim (*Delivered*)
  * Menggunakan interaktivitas popover Alpine.js: saat bulatan warna diklik, muncul kartu popover keterangan moda.
* **Interaktivitas Zoom & Scroll Kursor**:
  * Mengaktifkan `scrollWheelZoom: true`, `touchZoom: true`, `wheelDebounceTime: 40`, dan `wheelPxPerZoomLevel: 60`.
  * Peta dapat langsung di-zoom in/out menggunakan putaran roda kursor tanpa tombol `Ctrl`, dan tetap mendukung pinch/pan 2 jari di trackpad/touchscreen.

---

## 5. Rencana Eksekusi Terkunci: Standardisasi Peta ke Esri World Imagery (Earthstar Geographics)

Bagian ini telah **100% DIKUNCI** dan siap dieksekusi tanpa perubahan:

### ✅ Keputusan 1: Komposisi Basemap & Tombol Switcher
* Mengganti total penggunaan *OpenStreetMap (OSM)* menjadi **© Esri — Earthstar Geographics (Esri World Imagery + Reference Boundaries/Places)** pada:
  * Detail Pengiriman Kargo (`resources/views/shipments/show.blade.php`)
  * Konsol Pelacakan Internal (`resources/views/tracking/index.blade.php`)
  * Pelacakan Publik (`resources/views/tracking/show.blade.php`)
  * Konfigurasi Default Layanan (`config/services.php`)
* Menyediakan tombol switcher basemap yang identik dengan Dasbor:
  * `🛰️ Satellite`: Esri World Imagery + layer batas wilayah transparan 70%.
  * `🗺️ Vector`: Carto Voyager clean vector.
* Background container peta distandarkan seragam ke **`#08162b`** (Deep Ocean Dark Command).

### ✅ Keputusan 2: Interaksi Direct Zoom Kursor
* Peta di seluruh halaman menerapkan **Direct Wheel Zoom** (`scrollWheelZoom: true`) dan gesture 2 jari tanpa mensyaratkan tombol `Ctrl`.
* Menghapus helper event listener lama yang mengunci tombol `Ctrl`.

### ✅ Keputusan 3: Format Atribusi Resmi & Minimalis
* Menggunakan atribusi resmi bawaan Leaflet di sudut kanan bawah canvas peta: `&copy; Esri &mdash; Earthstar Geographics`.
* Menghilangkan baris teks footer statis tambahan di bawah peta yang memuat label lama *OpenStreetMap contributors*.
* Memperbarui default konfigurasi pada `config/services.php`.

### ✅ Keputusan 4: Anti-Grey Box & Batas Peta Dunia
* Menerapkan parameter pembatas seragam pada setiap inisialisasi peta:
  * `minZoom: 2`
  * `maxZoom: 18`
  * `maxBounds: [[-85.06, -180], [85.06, 180]]`
  * `maxBoundsViscosity: 1.0`
  * `noWrap: true` pada setiap layer tile.

### ✅ Keputusan 5: Gaya Marker Waypoint Konsinyasi
* Mempertahankan **Pin Teardrop SVG Moda** (ikon spesifik kapal laut, pesawat udara, truk darat, tanda seru disrupsi, dan centang serah terima) dengan penyesuaian drop-shadow dan outline putih kontras tinggi di atas citra satelit Esri.

---

## 6. Rencana Eksekusi Terkunci: Fitur Penyelesaian & Pemulihan Kendala (Resolve Exception)

Bagian ini merespons kebutuhan operasional kargo saat mengalami gangguan jadwal/insiden:

### A. Penjelasan 3 Formulir Operasional (Detail Pengiriman)
1. **Catat Riwayat Pelacakan & Perubahan Status**: Mencatat pergerakan titik transit normal kargo di lapangan (*PICKUP, IN_TRANSIT, CUSTOMS_CLEARANCE, AWAITING_CUSTOMER_PICKUP*).
2. **Laporkan Keterlambatan / Kendala Jadwal**: Melaporkan insiden tak terduga (cuaca buruk, penundaan kapal, kendala dokumen pabean). Menambahkan jam dampak ETA, mengubah status kargo menjadi `DELAYED` atau `CRITICAL_EXCEPTION`, dan memicu radar merah di Dasbor.
3. **Konfirmasi Pemenuhan Pengiriman Akhir**: Menutup pengiriman kargo dengan tanda terima resmi (*Proof of Delivery / GRN*), mengunci emisi karbon GLEC terverifikasi, dan mengubah status menjadi `DELIVERED`.

### ✅ Keputusan 6: Penempatan Bagian Pemulihan Kendala
* **Pada Halaman Detail Pengiriman (`shipments.show`)**:
  * Ketika kargo memiliki kendala aktif (`$shipment->activeExceptions->count() > 0`), sistem menampilkan kartu khusus: **"🛠️ Selesaikan & Pulihkan Kendala Operasional (Resolve Exception)"** di kolom formulir kanan (terletak tepat di atas formulir lapor kendala baru).
  * Kartu ini memuat ringkasan insiden yang sedang aktif, input catatan mitigasi/penyelesaian, serta pilihan dropdown status pemulihan.
* **Pada Konsol Pelacakan Internal (`tracking.index`)**:
  * Menyediakan tombol aksi cepat `[🛠️ Mitigasi / Selesaikan Kendala]` bagi operator/admin pada kargo yang mengalami kendala, memunculkan modal penyelesaian langsung di tempat.
* **Otorisasi**: Hanya akun dengan hak akses **Operator** dan **Admin** yang dapat menyelesaikan kendala (`canManageShipments`).

### ✅ Keputusan 7: Penentuan Status Pemulihan Fleksibel
* Operator dapat memilih status kargo yang ingin dilanjutkan (`resume_status`):
  * `IN_TRANSIT` (Melanjutkan perjalanan koridor - *Default*)
  * `CUSTOMS_CLEARANCE` (Melanjutkan pemeriksaan pabean)
  * `AWAITING_CUSTOMER_PICKUP` (Kargo siap diambil di terminal tujuan)
  * `OUT_FOR_DELIVERY` (Keluar untuk pengantaran last-mile)
* Saat formulir dikirim (POST `exceptions.resolve`):
  1. Exception ditandai selesai (`is_resolved = true`, waktu `resolved_at` dicatat).
  2. Status pengiriman dipulihkan ke status yang dipilih.
  3. Mencatat `TrackingEvent` tipe `EXCEPTION_RESOLVED` di linimasa pelacakan publik/klien.
  4. Radar dan pin peta kargo kembali ke warna normal koridor.
  5. Menghapus kargo dari daftar *"Antrean Kendala Prioritas"* di Dasbor.
  6. Mencatat riwayat mitigasi ke dalam `AuditLog`.

---

## 8. Sesi Diskusi Lanjutan: Perilaku Gestur 2 Jari vs Zoom Kursor (Trackpad & Scroll)

### ✅ Keputusan 8: Pemisahan Gestur Gulir Halaman & Pergeseran Peta (DIKUNCI)
* **Hasil Kesepakatan**:
  * Saat pengguna menggesekkan **2 jari** pada trackpad laptop atau layar sentuh, gestur tersebut **menggulir (scroll) halaman website ke atas/bawah secara bebas dan alami**, tanpa terperangkap atau membekukan scroll halaman saat kursor melintas di atas kanvas peta.
  * Untuk **menggeser posisi kamera peta (Pan Map)**: Pengguna menggunakan interaksi standar **klik-kiri mouse & seret (*drag*)**.

### ✅ Keputusan 9: Mekanisme Zoom In & Out Bebas Konflik & Gulir Murni Halaman (DIKUNCI)
* **Hasil Kesepakatan**:
  * Peta diatur dengan `scrollWheelZoom: false` dengan pemisahan mutlak:
    1. **Gulir Halaman Normal (*Page Scroll*)**: Saat pengguna memutar roda kursor atau mengusap 2 jari di trackpad ke atas/bawah secara biasa (`e.ctrlKey === false`), event **100% murni menggulir (*scroll*) seluruh halaman web** tanpa ada interupsi atau pencegatan pada kanvas peta.
    2. **Mencubit Kursor Trackpad (*Pinch-to-zoom*)**: Saat pengguna melakukan gestur cubit 2 jari pada trackpad laptop (sinyal standar browser `e.ctrlKey === true`), sistem secara presisi melakukan **zoom in (cubit membuka) & zoom out (cubit menutup)** pada peta Leaflet serta mencegah zoom seluruh jendela peramban.
  * Menambahkan style `touch-action: pan-y !important;` pada kanvas kontainer peta agar gesture scroll vertikal peramban tidak diintersep oleh CSS Leaflet.
  * **Cara Zoom In & Out Peta Lainnya**:
    1. **Tombol Pengendali**: Tombol floating **`[+]`** dan **`[−]`** resmi Leaflet di sudut peta.
    2. **Pintas Tampilan**: Tombol **`Fit Network` / `Suaikan Jaringan` / `World View`**.
    3. **Klik Ganda**: Fitur **Double-Click Zoom** (`doubleClickZoom: true`).
    4. **Cubit Layar Sentuh**: Gestur **Cubit 2 Jari (*Pinch-to-zoom*)** pada layar sentuh (`touchZoom: true`).
  * **Cara Menggeser Peta (Pan Map)**: Menggunakan interaksi **Klik-kiri & seret (*drag*)**.
  * **Penghapusan Keterangan Bantuan (Floating Helper Ditiadakan)**:
    * Seluruh teks bantuan mengambang (`"Klik rute kargo • Ctrl + Gulir untuk memperbesar"`) tetap **dihapus 100%** dari seluruh tampilan dasbor agar kanvas peta terlihat bersih, lapang, dan minimalis.

### ✅ Keputusan 10: Cakupan Penerapan 100% Seluruh Modul (DIKUNCI)
* **Hasil Kesepakatan**:
  * Standar interaksi bersih ini diterapkan secara **100% seragam pada seluruh modul peta di proyek**:
    1. **Dasbor Administrator** (`/admin/dashboard`) &mdash; *Golden Reference*
    2. **Dasbor Operator** (`/operator/dashboard`)
    3. **Dasbor Pelanggan** (`/customer/dashboard`)
    4. **Detail Pengiriman Kargo** (`/shipments/{id}`)
    5. **Konsol Pelacakan Internal** (`/tracking`)
    6. **Portal Pelacakan Publik** (`/track/{tracking_number}`)
  * Semua modul menerapkan `scrollWheelZoom: false`, `touch-action: pan-y !important;`, handler khusus cubit trackpad (`e.ctrlKey`), tombol pengendali zoom `[+]`/`[-]`, serta tanpa floating helper teks.

---

## 10. Riwayat Diskusi 4: Transformasi Formulir Kargo Multimoda (Split 2-Kolom & Toolbar Quick-Action)

Sesi wawancara mendalam `/grill-me` menghasilkan serangkaian kesepakatan desain untuk halaman pengiriman kargo baru (`/shipments/create`):

### ✅ Keputusan 11: Pemisahan Data Mandiri vs Data Demo Cepat (DIKUNCI)
* **Formulir Bersih Default**: Seluruh kolom input pada formulir tidak lagi memuat data dummy *hardcoded*. Kolom berstatus kosong dengan *placeholder* instruksi yang jelas agar pengguna siap menginput data mandiri kapan saja.
* **Floating Action Bar (Di Atas Kolom Kiri)**:
  * Tombol **`[⚡ Isi Data Contoh (Demo Quick-Fill)]`**: Sekali klik untuk mengisi skenario kargo internasional realistis (asal, tujuan, shipper, consignee, manifes sub-items, dan berat) guna kemudahan demo dan pengujian instan.
  * Tombol **`[🗑️ Kosongkan Formulir]`**: Sekali klik untuk mengosongkan seluruh kolom input secara instan tanpa perlu menghapus manual.

### ✅ Keputusan 12: Layout Split 2-Kolom Berimbang (Side-by-Side) (DIKUNCI)
* Mengubah susunan 4 frame besar yang sebelumnya bertumpuk panjang ke bawah menjadi **Grid 2-Kolom Ergonomis**:
  * **Kolom Kiri (Lebar 7/12 — Formulir Data Operasional)**: Disajikan dalam format seksi terbuka kompak:
    * *Seksi 1: Tingkat Layanan & Kesepakatan Tujuan*
    * *Seksi 2: Pengirim (Shipper) & Penerima (Consignee)* dengan pemilih kode negara telepon internasional.
    * *Seksi 3: Spesifikasi Kargo & Manifes Sub-Items* dengan fitur **Sinkronisasi Cerdas Sub-Items** ke Berat Kargo Utama.
  * **Kolom Kanan (Lebar 5/12 — Sticky Cockpit Telemetri Multimoda)**:
    * Menempel di layar (*sticky*) saat kolom kiri digulir.
    * *Pemilih Strategi Keberlanjutan Multimoda* (Eco Hijau, Seimbang, Ekspres Udara).
    * *Simulator Langsung Emisi Karbon GLEC v3.0 & Estimasi Tarif*:
      * Menghadirkan **Status Siaga Elegan** saat form kosong (menampilkan 0 km, 0.0 kg CO₂e, status *"Menunggu Input Rute"*, dan memperbaiki bug `NaN% Cleaner`).
      * Menampilkan **Rumus Kecil Edukatif ISO 14083**:
        $$\text{Emisi (kg } CO_2e) = \text{Berat (t)} \times \text{Jarak (km)} \times \text{Intensitas Moda (g/t-km)} \div 1.000$$
    * *Kartu Linimasa Multimoda Interaktif*: Pratinjau visual rangkaian transit dinamis (badge moda ⚓/✈️/🚛, jarak km, dan emisi per kaki rute).
    * *Penugasan Pengangkut & Referensi Armada*.
    * *Tombol Aksi Utama*: Tombol `[Kirim Konsinyasi & Terbitkan Resi Pelacakan]` berada di dasar panel kanan, selalu terlihat dan siap diklik tanpa perlu menggulir ke dasar halaman.

---

## 11. Status Master Dokumen: 100% TERKUNCI & TELAH TERVERIFIKASI 🔒

Seluruh poin hasil diskusi `/grill-me` formulir kargo telah disepakati dan dikunci ke dalam master dokumen arsitektur proyek.

---

## 12. Riwayat Diskusi 5: Kompaksi Landing Page, Konsol Pelacakan Cerdas, Penanganan Kendala & Kapsul Laporan

Sesi wawancara mendalam `/grill-me` dan perencanaan arsitektur menyeluruh selaras dengan panduan penilaian tugas besar **UAS CargoTrace Final Project Brief 2**:

### 🎯 Poin Masukan & Kebutuhan Pengguna
1. **Landing Page (`/` - `welcome.blade.php`)**:
   - Dibuat lebih kecil (kompak) dan padat namun tetap berkesan lapang (*spacious* & elegan).
   - Menambahkan latar belakang gambar foto logistik multimoda (`media_1795608574000_825639b1.jpg`) dengan opasitas 70% dipadukan dengan overlay gelap slate navy.
2. **Pembersihan Fitur Sesuai Tempatnya & Selaras Brief PPT UAS**:
   - Menghapus fitur yang berlebihan/tidak relevan dan menempatkan setiap kontrol pada konteks peran yang tepat (Admin, Operator, Customer, Public) tanpa melenceng sedikitpun dari kriteria brief PPT UAS.
3. **Penyelesaian Masalah Pencatatan Riwayat & Resolusi Kendala (*Exception & Tracking Lifecycle*)**:
   - Mengatasi isu "tak ada yang berubah" saat menyelesaikan kendala atau menambah event pelacakan dengan menyempurnakan alur transisi status (*State Transition Pipeline*) dan memunculkan notifikasi/umpan balik yang jelas.
4. **Transformasi Layar Pelacakan Kargo (`/tracking`)**:
   - Kotak pencarian dibuat jauh lebih besar dan mencolok (*Hero Search Bar*).
   - Elemen lainnya dirapikan dan dibuat lebih kompak.
   - **Tampilan Awal Bersih (*Clean Idle State*)**: Saat halaman pertama kali dibuka, tidak langsung memuat peta dan rincian kargo acak, melainkan menampilkan kapsul/pills radar pelacakan cepat (*Hot Consignments & Active Dispatches*). Begitu pengguna mencari nomor resi atau mengklik salah satu kapsul, barulah peta dan instrumen pelacakan lengkap ditampilkan.
   - Menghilangkan kapsul filter "selesaikan masalah" yang redundant/sama.
   - Menyematkan **Frame/Kartu Khusus Terpadu** langsung di halaman pelacakan untuk:
     a) Mencatat riwayat peristiwa pelacakan kargo (*record tracking event*).
     b) Menyelesaikan kendala aktif (*resolve exception*) dan mengubah status kargo secara instan.
   - Memindahkan komponen **Radar Cuaca Satelit / Metocean** ke posisi teratas konsol pelacakan.
5. **Perapian Laporan & Komponen Pagination Kapsul**:
   - Merapikan tabel laporan operasional dan laporan emisi ESG pelanggan.
   - Menghadirkan navigasi halaman bergaya **Kapsul/Pill Pagination** (`< [1] [2] [3] >`) yang modern dan interaktif.

### 📚 Istilah Teknis & Konsep Kunci untuk Ujian UAS
* **State Machine & Lifecycle Transition**: Sistem penjaga alur status kargo di server agar transisi dari `CREATED` hingga `DELIVERED` logis dan terhindar dari inkonsistensi data.
* **Active Exception Mitigation**: Prosedur standar ISO dalam mencatat insiden keterlambatan/kerusakan dan resolusi mitigasinya sebelum status kargo diaktifkan kembali.
* **Zero-State / Clean Slate Pattern**: Pola desain UI di mana sistem tidak menampilkan data berat di awal sebelum dipicu oleh pencarian pengguna, menghemat beban memori dan memberikan kesan profesional.
* **Pill-based Segmented Pagination**: Navigasi data berbentuk kapsul modern yang memecah ribuan baris logistik menjadi lembaran rapi tanpa memperlambat performa web.
* **WTW Carbon Accounting (GLEC v3.0 / ISO 14083)**: Metode baku internasional penghitungan emisi gas rumah kaca logistik multimoda dari sumber bahan bakar hingga roda kendaraan (*Well-to-Wheel*).

---

## 13. Riwayat Diskusi 6: Keputusan Modul Operasional & Visi Rombak Total Landing Page (Modern Split-Hero)

### ✅ Ringkasan Keputusan Terkunci Hasil Sesi Diskusi 5
Berdasarkan jawaban resmi pengguna atas 10 pertanyaan diskusi arsitektur:
1. **Konsol Pelacakan (`/tracking`) - Status Awal Bersih (DIKUNCI)**: Menggunakan pola *Clean Slate (Zero-State)*. Saat dibuka tanpa parameter resi, tampil kotak pencarian akbar di tengah dengan kapsul radar kargo cepat. Kanvas peta dan instrumen telemetri baru dimuat saat resi dicari/diklik.
2. **Latar Belakang Foto Hero (DIKUNCI)**: Menggunakan foto multimoda dengan opasitas 70% dan lapisan gelap Navy/Slate-900 untuk mempertahankan kontras teks putih tajam (WCAG AAA).
3. **Posisi Radar Cuaca Satelit / Metocean (DIKUNCI)**: Ditempatkan sebagai banner/kartu ringkas 4x4 di samping kartu estimasi CO2e.
4. **Mekanisme Umpan Balik Resolusi Kendala (DIKUNCI)**: Memberikan alert notifikasi hijau (sukses) atau merah (gagal) yang mencolok, memperbarui status kargo baik di dalam kanvas peta maupun di luar peta, serta otomatis mencatat riwayat event pelacakan `EXCEPTION_RESOLVED`.
5. **Frame Aksi Pelacakan Terpadu (DIKUNCI)**: Menggunakan kartu kontekstual langsung di halaman (amber saat kendala aktif, biru untuk catat event baru) tanpa modal tersembunyi.
6. **Penghapusan Kapsul Filter Duplikat (DIKUNCI)**: Kapsul filter 'Selesaikan Masalah' resmi dihapus dari UI.
7. **Pagination Laporan (DIKUNCI)**: 10 baris konsinyasi per halaman dengan tombol navigasi kapsul modern `[ < ] ( 1 ) ( 2 ) ( 3 ) [ > ]`.
8. **Lingkup Agregasi KPI Laporan (DIKUNCI)**: Metrik ringkasan kartu KPI di bagian atas laporan tetap menghitung total kumulatif seluruh periode tanggal (*Global Scope*).
9. **Otorisasi Hak Akses RBAC (DIKUNCI)**: Otorisasi server dikunci 100% ketat sesuai standar brief PPT UAS (Admin, Operator, Customer, Public).

### 🚀 Arah Desain Baru: Rombak Total Landing Page (Modern Split-Hero & Visual Cards)
Pengguna menolak desain monoton sebelumnya dan menetapkan arah arsitektur visual baru:
* **Layout Modern Split-Hero**:
  * **Kolom Kiri**: Tipografi headline bernas, sub-headline, badge trust GLEC ISO 14083, dan Call-to-Action (CTA) interaktif.
  * **Kolom Kanan**: Foto kargo multimoda berbingkai sudut melengkung halus (*rounded-3xl*), dilengkapi efek bayangan mendalam dan **Kartu Telemetri Mengambang (*Floating Metric Cards*)** seperti status kapal berlayar, kecepatan armada, dan estimasi reduksi CO2e.
* **Bilah Pelacakan Mengambang (*Floating Tracking Bar*)**:
  * Kotak pencarian resi yang menonjol dan melayang di persimpangan antara Hero Section dan bagian konten berikutnya dengan input font mono, tombol lacak bercahaya (*glow accent*), dan tombol cepat nomor resi demo UAS.
* **Kartu Visual Bergambar (*Image-Driven Multimodal Cards*)**:
  * Menggantikan kartu flat monoton menjadi kartu visual kaya gambar dengan tag emisi GLEC v3.0, rute koridor, dan spesifikasi moda laut, darat, dan udara.
* **Palet Warna Resmi EcoHorizon**: Tetap mematuhi [AGENTS.md](file:///c:/Users/MY%20PC/Documents/Project/EcoHorizon%20Global/AGENTS.md) (Soft White, Sky Blue `#0284c7`, Emerald `#10b981`, Slate Navy `#0f172a`, Teal).
* **Dukungan Bilingual Penuh (EN/ID)** via `{{ __('...') }}`.
* **Aturan Mutlak**: DILARANG mengeksekusi kode sebelum sesi wawancara mendalam selesai dan disetujui.

---

## 14. Riwayat Diskusi 7: Konsensus Final & Penguncian Spesifikasi Komprehensif (STATUS: FIKS)

Pengguna telah mengonfirmasi persetujuan untuk seluruh modul (Modul B, C, D) serta butir 6, 7, 8, 9, 10 dengan instruksi penegasan khusus:

### 🔒 DAFTAR KEPUTUSAN YANG TELAH DIKUNCI (100% FIKS)
1. **[FIKS] Konsol Pelacakan (`/tracking`) - Clean Slate (Zero-State)**:
   - Kotak pencarian resi akbar (*Prominent Search Bar*) di posisi sentral saat halaman pertama dibuka.
   - Peta interaktif dan telemetri berat hanya dimuat saat resi dicari atau diklik melalui kapsul radar kargo cepat (*Hot Shipments & Active Dispatches*).
   - Kapsul filter duplikat 'Selesaikan Masalah' resmi dihapus.
2. **[FIKS] Widget Radar Cuaca Satelit / Metocean**:
   - Ditempatkan sebagai banner/kartu kompak 4x4 di samping kartu estimasi emisi CO₂e.
3. **[FIKS] Siklus Hidup Kendala & Transisi Status (Peta & Non-Peta)**:
   - Tampilkan kotak alert feedback hijau (sukses) atau merah (gagal) yang mencolok di atas formulir.
   - Setiap kendala yang diselesaikan (`EXCEPTION_RESOLVED`) otomatis memperbarui status kargo baik pada **Leaflet Peta** (garis rute berubah dari putus-putus merah menjadi solid hijau/biru, marker diperbarui) maupun pada **komponen luar peta** (badge status kargo dan linimasa pelacakan).
4. **[FIKS] Frame Aksi Pelacakan Terpadu**:
   - Kartu kontekstual langsung di halaman pelacakan (tanpa modal tersembunyi): kartu amber untuk resolusi kendala aktif dan kartu biru untuk mencatat event pelacakan baru.
5. **[FIKS] Komponen Pagination Kapsul Global (`< [1] [2] [3] >`)**:
   - Format kapsul modern berbentuk pill dengan batas 10 data per halaman.
   - Diterapkan secara seragam dan konsisten di seluruh tabel sistem: Laporan Operator, Laporan Customer, Manajemen Pengiriman Admin, Dasbor Customer, dan ESG Ledger.
   - Ringkasan kartu metrik KPI di atas tabel tetap menghitung total kumulatif seluruh rentang tanggal (*Global Scope*).
6. **[FIKS] Rombak Total Landing Page (Split-Hero & Visual Cards)**:
   - **Hero Section**: Rampingkan padding vertikal menjadi `py-10 sm:py-14 lg:py-16`.
   - **Kolom Kiri**: Teks headline, sub-headline, badge sertifikasi GLEC ISO 14083, dan tombol Dual CTA.
   - **Kolom Kanan**: Foto kargo multimoda melengkung (`rounded-3xl`) dengan lapisan `opacity-90` dan pembungkus gelap `bg-slate-900/60 mix-blend-multiply` dipadukan 2 floating telemetry cards (Kapal aktif & Reduksi emisi hijau).
   - **Floating Tracking Bar**: Bilah pelacakan resi mengambang di persimpangan seksi dengan tombol skenario kargo demo 1-klik untuk dosen.
   - **Kartu Visual Bergambar Moda**: Mengganti kotak teks dengan kartu bergambar untuk Laut, Darat, dan Udara lengkap dengan indikator intensitas emisi GLEC v3.0.
   - **Palet Warna Resmi**: Soft White, Sky Blue `#0284c7`, Emerald `#10b981`, Slate Navy `#0f172a`, dan Teal.
   - **Dukungan Penuh Bilingual**: Seluruh teks baru didaftarkan di `lang/en.json` dan `lang/id.json`.
7. **[FIKS] Penyetaraan Estetika Seluruh Peran (Role Visual Parity)**:
   - Standar estetika, kartu metrik, palet warna, dan micro-interaction pada Dasbor Operator dan Customer disetarakan kualitasnya dengan Dasbor Admin (*Golden Reference*), dengan tetap mematuhi otorisasi peran (RBAC) ketat di sisi server.
8. **[FIKS] Baris Metrik Terpadu Ramping Landing Page**:
   - 4 kolom metrik di bawah Hero Section ditata sebagai satu strip bar terpadu yang ramping dengan garis pemisah halus vertikal, tinggi dikurangi 30% agar padat dan tidak boros ruang.
9. **[FIKS] Visualisasi Resolusi Kendala pada Peta Leaflet**:
   - Garis rute koridor di peta langsung bertransformasi dari putus-putus merah/oranye menjadi garis solid hijau/biru cerah, dan popup marker kargo menyematkan badge status *"Normal Transit - Kendala Teratasi"*.
10. **[FIKS] Frame Konfirmasi Pemenuhan Pengiriman Akhir (*Final Delivery Fulfillment Frame*)**:
    - Selain kartu adaptif mitigasi/event, konsol pelacakan dilengkapi frame khusus yang selalu siap untuk mengonfirmasi serah terima pengiriman akhir (*Proof of Delivery* / POD, nama penerima, catatan serah terima, dan pembaruan status final ke `DELIVERED`).
11. **[FIKS] Kapsul Pagination Global Sistem**:
    - Mengimplementasikan view Blade pagination global (`resources/views/vendor/pagination/tailwind.blade.php`) berformat kapsul modern `< [1] [2] [3] >`, sehingga otomatis seragam di seluruh tabel aplikasi: Laporan Operator, Laporan Customer, Manajemen Pengiriman Admin, Dasbor Pelanggan, dan ESG Ledger.

---

## 15. Riwayat Eksekusi & Verifikasi Mutu (100% SELESAI & LULUS)

Seluruh rencana eksekusi pada dokumen [rencana_perbaikan_landing_tracking_laporan.md](file:///C:/Users/MY%20PC/.gemini/antigravity/brain/59600510-49dd-4e31-81e2-468be53c4f1e/rencana_perbaikan_landing_tracking_laporan.md) telah selesai diimplementasikan dan diverifikasi dengan hasil:

1. **Automated Testing (`php artisan test`)**:
   - Total pengujian: **57 passed (326 assertions)**.
   - Status: **100% PASS (0 failure, 0 error)**.
2. **Kompilasi Frontend (`npm run build`)**:
   - Status: Sukses dalam 3.23s (TailwindCSS v4 & Vite).
3. **Pembersihan Cache (`php artisan optimize:clear`)**:
   - Seluruh cache konfigurasi, route, event, dan view Blade telah dibersihkan secara sempurna.
4. **Kepatuhan Brand & RBAC**:
   - Nama resmi `EcoHorizon Global` dan Golden Reference Admin tetap 100% terjaga.
   - Hak akses server-side RBAC teruji ketat (Admin, Operator, Customer, Public).

---

## 16. Riwayat Diskusi 8: Transformasi Bento Grid, Fluid Organic Wave & Kalkulator Emisi Ringkas (STATUS: FIKS)

Pengguna menyampaikan instruksi untuk mempercantik dan merampingkan bagian tengah Landing Page agar tidak monoton memanjang ke bawah (*full stacked downward*), dengan menjadikan antarmuka referensi modern **Travorra UI** sebagai inspirasi visual.

### 🔒 DAFTAR KEPUTUSAN PENGGUNA (100% FIKS):
1. **[FIKS] Tata Letak Asimetris Bento Grid (Pilihan A)**: Mengubah aliran kaku linier menjadi penataan asimetris modern yang dinamis dan proporsional.
2. **[FIKS] Kartu Moda Multimoda Slate-Teal & Cahaya Neon (Pilihan C)**: Kartu bernuansa *Slate Dark* dengan gradasi toska/teal halus (`bg-slate-900/95 border border-teal-500/30`) dipadukan aksen cahaya neon (*border glow*): Sky Blue (Laut), Emerald (Darat), dan Indigo (Udara).
3. **[FIKS] Navigasi Responsif Kartu Moda (Pilihan A)**: 3 kartu berdampingan elegan di layar Desktop, dan otomatis menjadi *horizontal carousel slider* geser halus dengan tombol panah kapsul `<` dan `>` pada layar tablet/ponsel.
4. **[FIKS] Kalkulator Emisi Karbon GLEC Interaktif Ringkas (Pilihan B)**: Dibuat split 2-kolom ringkas dan padat (tinggi terkontrol ~380px–420px, tidak memakan 1 layar penuh). Kolom kiri input interaktif (moda, jarak, berat ton) dan kolom kanan kartu komputasi emisi real-time instan dengan penghematan emisi GLEC.
5. **[FIKS] Transisi Pembatas Seksi Lekukan Organik (Pilihan A)**: Menggunakan kurva melengkung halus (*Fluid Organic Wave Transition*) antara Hero Section gelap menuju kanvas konten putih lembut.
6. **[FIKS] Seksi 4 Pilar Arsitektur UAS (DIHAPUS)**: Dihapus dari landing page publik agar halaman tidak terlalu penuh.
7. **[FIKS] Tingkat Layanan SLA Seragam Toska Gradasi Teal (Pilihan A)**: 3 kartu tingkat layanan (B2B, Door to Port, Port to Port) menggunakan tema visual seragam: warna toska gradasi teal, diagram alur penyerahan kargo (`●───►`), dan badge POD.
8. **[FIKS] Metrik Statistik Publik Dihapus demi Keamanan Bisnis (DIHAPUS)**:
   * **Analisis Risiko Bisnis**: Menampilkan volume kargo, total jarak, dan angka emisi database secara terbuka berisiko dimanfaatkan oleh kompetitor (*commercial intelligence scraping*) serta berisiko melanggar ekspektasi kerahasiaan (*data governance / NDA*) klien korporat enterprise.
   * **Keputusan**: Dihapus dari halaman muka publik. Data metrik kumulatif ini tetap aman dan eksklusif di dalam portal Admin dan Operator.
9. **[FIKS] Kartu Sorotan Promo Tambahan (DIHAPUS)**: Dihapus agar landing page tetap ringkas, bersih, dan berfokus pada fungsi inti.
10. **[FIKS] Interaktivitas Mikro Visual (Kombinasi A + C)**: Efek *hover zoom* halus (`scale-[1.02]`), border glow toska/teal neon, dan titik denyut radar (*pulsing radar dot*) yang elegan tanpa animasi berlebihan.
11. **[FIKS] Palet Warna Resmi EcoHorizon Global (Pilihan A)**: Tetap patuh pada [AGENTS.md](file:///c:/Users/MY%20PC/Documents/Project/EcoHorizon%20Global/AGENTS.md) (Brand Navy `#0f172a`, Sky Blue `#0284c7`, Emerald `#10b981`, Toska/Teal, Soft White `#f8fafc`).
12. **[FIKS] Kualitas Sistem & Lokalisasi Bilingual (Pilihan A)**: Seluruh teks baru didaftarkan di `lang/en.json` dan `lang/id.json`, serta pengujian otomatis wajib lulus 100% PASS.

---

## 17. Riwayat Diskusi 9: Penyesuaian Visual Presisi Berdasarkan Coretan Gambar Pengguna & Travorra UI (STATUS: FIKS)

Pengguna mengirimkan 3 gambar tangkapan layar dengan coretan warna (Kuning: Perbaikan, Merah: Hapus, Hijau: Kalkulator Karbon) dan mengonfirmasi preferensi interaktif `/grill-me`:

### 🔒 DAFTAR KEPUTUSAN TERKUNCI (100% FIKS):
1. **[FIKS] Masker Lengkung Organik Foto Hero (Gambar 1 - Kuning)**: Sisi kanan Hero Section dibungkus masker lengkung organik mengalir (*Fluid Wave Shape Mask* ala Travorra) yang menyelimuti foto kargo multimoda.
2. **[FIKS] Pembersihan Bilah Pencarian Resi (Gambar 1 - Merah)**: 4 tombol resi demo di bawah input search bar dihapus total sehingga bilah pencarian menjadi sangat ramping, bersih, dan elegan.
3. **[FIKS] Tata Letak Sejajar 1 Baris Bento Grid (Gambar 2 - Hijau & Kuning)**:
   * **Sisi Kiri (Kotak Hijau Coretan)**: Kalkulator Emisi Karbon GLEC interaktif reaktif via Alpine.js.
   * **Sisi Kanan (Kotak Kuning Coretan)**: Carousel kartu vertikal dengan tombol navigasi `[ < ]` dan `[ > ]`.
4. **[FIKS] Transisi Pagination ke Tingkat Layanan Pengiriman**:
   * Menekan panah `[ > ]` atau pagination ke-2 pada carousel kanan akan bertransisi mulus memunculkan 3 kartu **Tingkat Layanan Pengiriman (B2B, Door to Port, Port to Port)**.
5. **[FIKS] Pemindahan Branding & Slogan Footer ke Bawah Kalkulator**:
   * Konten identitas EcoHorizon Global dari footer (logo, deskripsi platform visibilitas kargo, dan slogan *"Lacak Setiap Pengiriman. Melangkah Menuju Masa Depan Berkelanjutan"*) dipindahkan ke bawah kalkulator karbon di sisi kiri, menggantikan letak elemen `120+ Destinations` ala Travorra.
6. **[FIKS] Penghapusan Total Elemen Redundan (Gambar 2 & 3 - Merah)**:
   * Seksi gelap 4 Pilar Arsitektur UAS: Dihapus total.
   * Banner "Siap menjelajahi kokpit operasional": Dihapus total.
   * Kolom deskripsi teks panjang di footer: Dihapus total.
7. **[FIKS] Footer Ramping 1 Baris Minimalis (Gambar 3 - Merah)**:
   * Footer disederhanakan menjadi 1 baris minimalis yang elegan: Logo EcoHorizon, Hak Cipta `© 2026 EcoHorizon Global`, indikator sistem aktif `● Sistem Beroperasi`, dan pemilih bahasa `[ ID | EN ]`.

### 🚀 HASIL EKSEKUSI & VERIFIKASI MUTU KOMPREHENSIF:
* **Tampilan Baru Telah Aktif di `welcome.blade.php`**:
  * Masker Lengkung Organik Penuh (*Fluid Wave Shape Mask* ala Travorra) sukses diterapkan pada foto Hero multimoda.
  * Bilah pencarian resi tampil sangat ramping dan bersih (seluruh tombol resi demo di bawahnya telah dihapus bersih).
  * Tata Letak Bento Sejajar 1 Baris:
    * Kiri: Kalkulator Emisi Karbon GLEC interaktif + Kartu Identitas & Slogan EcoHorizon (dari footer lama).
    * Kanan: Carousel Horisontal Kartu Vertikal dengan panah `[ < ]` dan `[ > ]`, yang saat digeser ke slide 2 memunculkan 3 kartu Tingkat Layanan SLA (B2B, Door to Port, Port to Port).
  * Seksi gelap 4 Pilar UAS, banner ajakan login, dan kolom deskripsi footer lama telah dihapus total.
  * Footer ramping 1 baris minimalis modern terpasang sempurna.
* **Automated Tests (`php artisan test`)**: **57 passed (326 assertions, 100% LULUS, 0 error)**.
* **Kompilasi Frontend (`npm run build`)**: Sukses dalam 4.62s via TailwindCSS v4 & Vite.
* **Pembersihan Cache (`php artisan optimize:clear`)**: Berhasil dibersihkan secara menyeluruh.





---

## 19. Riwayat Diskusi 11: Restorasi Latar Belakang Foto Hero Multimoda & Preservasi Desain Modern (STATUS: FIKS)

Pengguna meminta latar belakang Hero dikembalikan menggunakan foto dengan estetika visual kaya seperti sebelumnya, sambil tetap mempertahankan seluruh perbaikan layout:

### 🔒 DAFTAR KEPUTUSAN TERKUNCI (100% FIKS):
1. **[FIKS] Restorasi Foto Operasional Kargo Multimoda pada Hero**:
   * Memasang kembali foto kargo multimoda (`landing-multimodal-bg.jpg`) pada latar belakang seksi Hero.
   * Dilengkapi gradien `from-slate-950 via-slate-900 to-sky-950`, opasitas 70%, dan overlay gelap `mix-blend-multiply` (`bg-slate-900/60`) agar kontras teks putih dan tombol CTA tetap tajam.
2. **[FIKS] Preservasi Bingkai Lengkung Fluida Organik Kanan**:
   * Bingkai lengkung fluida kanan dengan foto kargo, radar berdenyut, dan kartu telemetri mengambang (*Active Vessel* & *-42.8% Abatement*) tetap dipertahankan.
3. **[FIKS] Preservasi Bilah Pencarian Mengambang Ramping**:
   * Tombol demo perjalanan di bawah bilah pencarian tetap dihapus bersih.
   * Kotak input pencarian tetap melayang elegan di atas gelombang pemisah.
4. **[FIKS] Preservasi Lebar Layar 1440px**:
   * Seluruh kontainer (Navbar, Hero, Bento Grid, Footer) tetap menggunakan `max-w-[1440px] px-4 sm:px-6 lg:px-10`, meniadakan margin kosong berlebih di layar desktop.
5. **[FIKS] Preservasi Keseimbangan Grid Bento Simetris**:
   * Kiri (`lg:col-span-5`): Kalkulator Emisi Karbon GLEC ISO 14083 interaktif.
   * Kanan (`lg:col-span-7`): Carousel Moda Transportasi (Slide 0) dan Tingkat Layanan SLA (Slide 1).
   * Kanan Bawah (`lg:col-span-7`): Kartu Identitas Platform & Slogan EcoHorizon Global diletakkan di bawah carousel untuk menyeimbangkan ketinggian grid.
6. **[FIKS] Preservasi Footer 1 Baris Minimalis Modern**:
   * Footer lama 4 kolom tetap dibuang; hanya menggunakan footer minimalis 1 baris di `guest.blade.php`.
---

## 20. Riwayat Diskusi 12: Penghapusan Garis Lengkung Pembatas Wave & Pembersihan Footer 4 Kolom Lama (STATUS: FIKS)

Pengguna meminta secara langsung:
"garis lengkungnya hapus. bagian bawah itu juga hapus. lngsung lakukan" dengan melampirkan tangkapan layar footer 3/4 kolom lama:

### 🔒 DAFTAR KEPUTUSAN TERKUNCI (100% FIKS):
1. **[FIKS] Penghapusan Garis Lengkung Wave SVG di Hero**:
   * Elemen transisi gelombang SVG lengkung putih (`viewBox="0 0 1200 120"`) pada bagian bawah Hero di [welcome.blade.php](file:///c:/Users/MY%20PC/Documents/Project/EcoHorizon%20Global/resources/views/welcome.blade.php) dihapus permanen.
   * Transisi dari Hero gelap ke latar terang kini bersih, tegas, dan bilah pencarian mengambang (`#track-bar`) melayang rapi di perbatasan.
2. **[FIKS] Pembersihan Footer 4 Kolom Lama di `guest.blade.php`**:
   * Bagian bawah footer lama (kolom identitas, kolom daftar link tingkat layanan, dan kolom karya proyek akademik) yang ditunjukkan pada tangkapan layar pengguna dihapus permanen dari [guest.blade.php](file:///c:/Users/MY%20PC/Documents/Project/EcoHorizon%20Global/resources/views/layouts/guest.blade.php).
   * Hanya mempertahankan **Footer 1 Baris Minimalis Modern** dengan status sistem aktif dan pemilih bahasa.
