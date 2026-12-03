# Smart Presensi & Payroll Terpadu — PKBM Pintar Berbakat (`presensi-pikat-v2`)

Sistem informasi presensi, penjadwalan Kegiatan Belajar Mengajar (KBM), perizinan, manajemen lembur/rapat, pelaporan terpadu, dan penggajian (*payroll*) multi-peran berbasis **Laravel**, **PWA (Progressive Web App)**, **GPS Geofencing**, dan **Web Push Notification** untuk **PKBM Pintar Berbakat**.

Sistem ini terintegrasi dua arah dengan ekosistem **SIMPIKAT** (Single Sign-On / SSO, ekspor-impor rekap mengajar & rapat tutor berbasis SK, serta pembukuan honor pegawai ke Buku Kas Umum).

---

## Ringkasan Arsitektur & Skala Proyek

| Komponen | Jumlah / Stack |
| :--- | :--- |
| **Backend** | PHP `^8.2`, Laravel Framework `^13.0`, Laravel Sanctum `^4.3` |
| **Frontend** | Blade, Tailwind CSS `^4.0`, Vite `^6.0`, Chart.js, Leaflet `^1.9`, Ionicons |
| **Dokumen & Ekspor** | `barryvdh/laravel-dompdf` (PDF), `maatwebsite/excel` (Excel/CSV) |
| **Notifikasi & PWA** | `minishlink/web-push` (VAPID), Service Worker (`public/sw.js`), Offline Queue (IndexedDB), Dark Mode |
| **Basis Data & Struktur** | **66** Migrasi, **28** Model Eloquent, **43** Controller, **11** Service Layer, **8** Artisan Command |
| **Pengujian Otomatis** | **61** File Test (58 Feature, 3 Unit — 360+ skenario uji PHPUnit) + Laravel Pint |

```mermaid
flowchart LR
    subgraph Aktor ["Pengguna Multi-Peran (Web & PWA)"]
        A1[Admin]
        A2[Kepala Sekolah]
        A3[Tutor]
        A4[Murid]
        A5[Peserta Magang]
    end

    subgraph Core ["Smart Presensi PKBM Pikat (Laravel)"]
        S1[PresensiService & GeofencingService]
        S2[JadwalRutinService & ShiftPresensiService]
        S3[LemburService & PayrollService]
        S4[LaporanPresensiService & AnalyticsService]
        S5[WebPushService & Scheduler WIB]
        S6[SimpikatAuthService & Export JSON/CSV]
    end

    subgraph External ["Integrasi & Infrastruktur"]
        DB[(MySQL / SQLite)]
        SIM[SIMPIKAT - SSO & BKU Keuangan]
        PUSH[Web Push / VAPID]
    end

    Aktor --> Core
    Core --> DB
    S6 <--> SIM
    S5 --> PUSH
```

---

## Hak Akses & Fitur Berdasarkan Peran (RBAC)

### 1. Administrator (`admin`)
- **Manajemen Akun & Master Data:** CRUD akun lintas peran (`Admin`, `Kepala Sekolah`, `Tutor`, `Murid`, `Magang`), impor/ekspor massal Excel/CSV, reset password, toggle status aktif, pengaturan tarif `honor_harian` pegawai, serta master **Jenjang Paket**, **Kelas/Rombel**, **Kategori Tutorial SK**, **Kategori Lembur**, **Lokasi Presensi (Multi-Geofence)**, **Jadwal/Shift Kerja**, dan **Pengaturan Presensi Terpusat**.
- **Penjadwalan KBM & Magang:** Pengelolaan pola jadwal rutin mingguan, generate sesi otomatis 4 minggu ke depan, pembuatan/edit/reschedule jadwal sesi KBM (dengan validasi ketat keseragaman rombel & jenjang paket), serta penugasan harian **WFO / WFH** untuk peserta magang (`jadwal_kerja_karyawan`).
- **Verifikasi Perizinan & Lupa Lapor:** Persetujuan/penolakan pengajuan Izin/Sakit (Tutor & Magang), input izin manual, verifikasi Lupa Lapor retroaktif, serta **auto-revert** data presensi & pemulihan status jadwal apabila pengajuan yang telah disetujui dihapus.
- **Manajemen Lembur & Rapat:** Penjadwalan agenda rapat bersama, verifikasi klaim lembur mandiri, dan pengaturan master tarif kegiatan lembur.
- **Pusat Laporan Terpadu (`/admin/laporan`):** 7 tab terpadu (**Hari Operasional**, **Presensi Tutor**, **Presensi Mandiri Murid**, **Pegawai & Pimpinan**, **Mahasiswa Magang**, **Perizinan & Lupa Lapor**, dan **Matriks Buku Induk 1–31**), tata letak *Data-First* dengan panel grafik kontekstual *collapsible*, peta lokasi presensi Leaflet, serta ekspor **PDF** & **Excel**.
- **Pusat Payroll Multi-Peran (`/admin/payroll`):** Siklus otorisasi berjenjang (*Draft → Verifikasi → Locked → Published*), tab terpisah **Honor Mengajar Tutor** dan **Honor Pegawai (Admin & Kepsek)**, cetak **Slip Gaji PDF** & **Rekap PDF/Excel**, broadcast notifikasi slip gaji, serta ekspor **JSON/CSV SIMPIKAT**.

### 2. Kepala Sekolah (`kepala_sekolah`)
- **Dashboard Eksekutif:** Statistik kehadiran harian, grafik tren 6 bulan, peringkat KPI tutor, dan presensi harian mandiri.
- **Otorisasi & Verifikasi:** Menyetujui/menolak pengajuan Izin/Sakit, Lupa Lapor, dan Lembur, serta memegang wewenang **Approve & Lock** periode payroll bulanan sebelum slip gaji dipublikasikan.
- **Laporan Pimpinan (`/kepsek/laporan`):** Monitoring Hari Operasional lintas peran, rekap kehadiran tutor bulanan, dan cetak PDF resmi.

### 3. Tutor (`tutor`)
- **Presensi KBM Kamera + GPS:** Clock-in & clock-out KBM (Tatap Muka Sekolah, Kunjungan Rumah, dan Online/Distance Learning) dengan validasi geofencing, deteksi otomatis sesi gabungan multi-rombel, estimasi honor dinamis sesuai SK, dan antrean *offline* (IndexedDB) saat tanpa koneksi internet.
- **Jadwal Sesi & Perizinan:** Melihat/membuat/menjadwal ulang sesi KBM, mengajukan Izin/Sakit (dengan lampiran surat), dan mengajukan Lupa Lapor.
- **Portal Lembur & Rapat (`/tutor/lembur`):** Check-in agenda rapat yang dijadwalkan pimpinan dan pengajuan lembur tugas khusus mandiri.
- **Slip Gaji Digital (`/tutor/payroll`):** Mengakses rincian honor KBM + lembur dan mengunduh Slip Gaji PDF (terkunci sampai periode resmi berstatus *Published*).

### 4. Murid (`murid`)
- Presensi mandiri harian berbasis kamera & lokasi geofence, riwayat kehadiran bulanan, profil akun, dan pengingat jadwal belajar via Web Push.

### 5. Peserta Magang (`magang`)
- Presensi kerja harian berbasis kamera & validasi mode **WFO** (wajib dalam radius kantor) atau **WFH** (fleksibel sesuai jadwal kerja harian), pencatatan akurasi GPS & deteksi *mock location*, pengajuan Izin/Sakit & Lupa Lapor, serta riwayat kehadiran PKL.

---

## Aturan Bisnis Utama (Payroll, Lembur & Integritas Data)

### Skema Perhitungan Honorarium
1. **Honor Mengajar Tutor (KBM — Snapshot Tarif SK):**
   - **Sesi 1 Kelas/Rombel Sama:** Dihitung per murid sesuai kategori layanan (misal Reguler `Rp. 75.000`, ABK `Rp. 100.000`, Distance Learning `Rp. 100.000` / ABK `Rp. 130.000`).
   - **Sesi Gabungan Komunitas (Multi-Rombel, 1 Jenjang Paket):** Tarif gabungan (default `Rp. 50.000` dari master `kategori_tutorial`) dikalikan jumlah rombel/kelas unik (`jumlah_rombel`).
   - **Sesi Flat Pertemuan:** Dihitung flat 1 kali per pertemuan dalam 1 jenjang paket.
2. **Honor Kehadiran Harian Pegawai (Admin & Kepala Sekolah):**
   - Dihitung dari jumlah hari hadir sah (`presensi_karyawan`) dikalikan `users.honor_harian` (default `Rp. 25.000`/hari; nilai `0` dihormati dan tidak ditimpa).
3. **Honor Lembur & Rapat (Multi-Peran):**
   - Berbasis tarif flat per sesi pertemuan/kegiatan (`kategori_lembur` & `kegiatan_lembur`). Hanya klaim berstatus **`disetujui`** yang masuk ke rekap payroll dan ekspor SIMPIKAT.
4. **Siklus Penguncian Payroll:**
   - `draft` (Admin) → `terverifikasi` (Admin) → `locked` (Kepala Sekolah) → `published` (Admin).
   - Snapshot rincian disimpan permanen pada `payroll_periods` & `payroll_items`.

### Keamanan, Konsistensi & Integritas Data
- **Pencegahan Duplikasi & Race Condition:** Unique index di level database pada presensi harian, presensi mandiri murid, presensi karyawan, dan `(kegiatan_lembur_id, user_id)` pada `presensi_lembur`, dipadukan dengan `DB::transaction()` + `lockForUpdate()`.
- **Anti-Fake GPS & Geofencing:** Menyimpan `lokasi_akurasi` dan sinyal `is_mocked`, serta validasi jarak Haversine terhadap titik `lokasi_presensi`.
- **Rate Limiting:** Pembatasan kustom pada `login` (5×/menit), `/push/subscribe` & `/push/unsubscribe` (10×/menit), serta `/push/test` (`push-test`, 6×/menit per User ID dengan response JSON 429 + header `Retry-After` dan cooldown tombol di frontend).
- **Format Mata Uang Terstandar (`Rp. 5.000.000`):** Auto-formatter real-time pada seluruh input uang (`resources/js/rupiah-input.js`) disertai middleware server-side `NormalizeRupiahInputs` agar angka murni selalu valid saat disimpan.
- **Branding & Favicon Dinamis:** Terpusat di `config/branding.php` & `App\Support\Branding` dengan *cache-busting* `?v=filemtime(...)` serta pencegahan cache statis di Service Worker (`public/sw.js`).
- **Isolasi Dev Tools:** `config/boost.php` membatasi Laravel Boost & `/_boost/browser-logs` hanya aktif pada `APP_ENV=local` (otomatis nonaktif di `production`).

---

## Struktur Direktori Utama

```text
presensi-pikat-v2/
├── app/
│   ├── Console/Commands/       # 8 Artisan command (reminder, auto-alpha, generate sesi, VAPID, quick-login)
│   ├── Exports/ & Imports/     # Ekspor/Impor Excel & CSV (Akun, Presensi, Jadwal, Payroll)
│   ├── Http/
│   │   ├── Controllers/        # Admin/, Kepsek/, Tutor/, Murid/, Magang/, Auth, Push, Profile
│   │   └── Middleware/         # RoleMiddleware, NormalizeRupiahInputs
│   ├── Models/                 # 28 Eloquent Models
│   ├── Services/               # 11 Service Layer (Payroll, Lembur, Presensi, Laporan, Geofencing, dll.)
│   └── Support/                # Branding helper (favicon/logo cache-busting & identitas lembaga)
├── config/                     # app.php, branding.php, boost.php, lokasi.php, auth.php, dll.
├── database/
│   ├── migrations/             # 66 migrasi skema basis data
│   └── seeders/                # Seeder master & seeder demo/uji integrasi
├── docs/                       # Dokumentasi SRS (.md & .docx), ERD (.md & .drawio), UML, BPMN, Roadmap
├── public/                     # manifest.json (PWA), sw.js (Service Worker), build assets
├── resources/
│   ├── css/                    # app.css (Tailwind v4 + design tokens + dark mode), searchable-select, toggle
│   ├── js/                     # app.js, push-notification.js, offline-presensi.js, rupiah-input.js, leaflet
│   └── views/                  # layouts/, admin/, kepsek/, tutor/, murid/, magang/, auth/, errors/
├── routes/                     # web.php, api.php, console.php (scheduler WIB)
└── tests/                      # 58 Feature Tests & 3 Unit Tests (PHPUnit)
```

---

## Instalasi & Menjalankan Secara Lokal

### Prasyarat
- PHP `>= 8.2` (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `gd`, `fileinfo`, `gmp`/`bcmath`)
- Composer `>= 2.x`
- Node.js `>= 20.x` & NPM
- MySQL / MariaDB (misalnya via Laragon)

### Langkah Setup
```bash
# 1. Install dependensi PHP & JavaScript
composer install
npm install

# 2. Salin konfigurasi environment & generate APP_KEY
cp .env.example .env
php artisan key:generate

# 3. Buat symbolic link storage (untuk foto presensi & lampiran izin)
php artisan storage:link

# 4. Jalankan migrasi & seeder master
php artisan migrate
php artisan db:seed

# 5. (Opsional) Generate VAPID keys untuk Web Push Notification
php artisan push:generate-vapid

# 6. Build aset frontend
npm run build
```

### Menjalankan Server Development
```bash
# Menjalankan Laravel server, queue listener, log pail, dan Vite sekaligus:
composer run dev

# Atau jalankan terpisah:
php artisan serve
npm run dev
```

---

## Variabel Lingkungan Penting (`.env`)

| Variabel | Default | Keterangan |
| :--- | :--- | :--- |
| `APP_ENV` | `local` | Gunakan `production` saat deploy (otomatis menonaktifkan Laravel Boost & quick login) |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu operasional WIB |
| `APP_BRAND_NAME` | `PKBM Pintar Berbakat` | Nama resmi lembaga (tampil di login & kop PDF) |
| `APP_BRAND_CITY` | `Bandung` | Kota pada tanda tangan dokumen PDF |
| `APP_BRAND_ADDRESS` | `Bandung, Jawa Barat` | Alamat pada kop slip gaji PDF |
| `APP_FAVICON_PATH` | `assets/img/Logo.jpeg` | Path relatif dari `public/` untuk favicon (otomatis cache-busting) |
| `APP_LOGO_PATH` | `assets/img/Logo.jpeg` | Path relatif dari `public/` untuk logo & ikon notifikasi |
| `SEKOLAH_LAT` / `SEKOLAH_LNG` | `-6.93085...` / `107.60746...` | Koordinat default titik pusat sekolah |
| `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` | — | Kunci VAPID untuk Web Push Notification |
| `SIMPIKAT_SSO_SECRET` | — | Secret key integrasi SSO SIMPIKAT (*fail-closed*) |

---

## Tugas Terjadwal (Laravel Scheduler — WIB)

Pastikan cron job server menjalankan `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`. Jadwal otomatis yang terdaftar di [routes/console.php](routes/console.php):

| Jadwal (WIB) | Perintah Artisan | Fungsi |
| :--- | :--- | :--- |
| `06:30` harian | `presensi:send-reminder --type=morning --role=all` | Pengingat jadwal pagi (Tutor, Murid, Magang) |
| Tiap 15 mnt (`07:00–18:00`) | `presensi:send-reminder --type=upcoming --role=all` | Pengingat 15–30 menit sebelum sesi |
| Tiap 15 mnt (`07:15–18:15`) | `presensi:send-reminder --type=late-warning --role=all` | Peringatan melewati batas toleransi masuk |
| Tiap 30 mnt (`09:00–18:00`) | `presensi:send-reminder --type=clockout` | Pengingat presensi pulang reguler |
| Tiap 30 mnt (`10:00–19:00`) | `presensi:send-reminder --type=clockout-overdue --role=all` | Peringatan lupa clock-out |
| `11:30` & `16:30` harian | `presensi:send-reminder --type=late-summary` | Rekap keterlambatan harian ke manajemen |
| `16:00` harian | `presensi:send-reminder --type=pending-approvals` | Ringkasan izin & lupa lapor menunggu approval |
| Minggu `23:00` | `jadwal:generate-sesi --weeks=4` | Auto-generate jadwal sesi KBM 4 minggu ke depan |
| `23:30` harian | `presensi:resolve-daily-status` | Menandai sesi KBM terlewat tanpa presensi/izin menjadi **Alpha** |

---

## Pengujian, Kualitas Kode & Seeder Uji

```bash
# Jalankan seluruh test suite PHPUnit
php artisan test --compact

# Jalankan formatter standar Laravel Pint
vendor/bin/pint --dirty --format agent

# Verifikasi kompilasi seluruh template Blade
php artisan view:clear && php artisan view:cache

# Seeder khusus uji coba (opsional, idempoten)
php artisan db:seed --class=SimpikatPayrollUjiSeeder       # Uji ekspor/impor KBM + rapat ke SIMPIKAT
php artisan db:seed --class=LemburDemoScreenshotSeeder     # Data demo lembur & rapat akun eksisting
php artisan db:seed --class=Hari4DemoScreenshotSeeder      # Data demo jadwal selesai, izin, & lupa lapor
```

---

## Dokumentasi Sistem (`docs/`)

Dokumentasi analisis dan perancangan lengkap tersedia di direktori `docs/`:
- **SRS (Software Requirements Specification):** `docs/SRS/srs_sistem_informasi_presensi_pkbmpikat.md` (dan berkas `.docx`)
- **ERD (Entity Relationship Diagram):** `docs/erd_sistem_informasi_presensi_pkbmpikat.md` & `docs/ERD/ERD Sistem Presensi PKBM Pikat.drawio` (3 halaman: ERD Inti, ERD Domain 9 Lembur/Payroll/Jadwal Kerja, dan Kamus Data 26 Entitas)
- **UML Use Case & Skenario:** `docs/uml_usecase_diagram_dan_skenario_lengkap_sistem_presensi.md`
- **BPMN 2.0 Proses Bisnis:** `docs/BPMN/proses_bisnis_yang_diusulkan_bpmn.md`
- **Roadmap & Progress Pengembangan:** `docs/roadmap_pengembangan_sistem_presensi.md` & `docs/progress_pengembangan_sistem_presensi.md`
