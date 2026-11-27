# PROGRESS PENGEMBANGAN SISTEM PRESENSI DIGITAL PKBM PIKAT

**Tanggal Pembaruan:** 19 November 2026  
**Versi Framework:** Laravel 13.31.0 (PHP 8.5.1)  
**Dokumentasi Resmi:** Tersedia dokumen formal Software Requirements Specification (SRS) berstandar IEEE pada `docs/SRS/srs_sistem_informasi_presensi_pkbmpikat.md`  
**Status Proyek:** Fase 1-9 (Keamanan, Multi-Moda, Multi-Geofence, Payroll SK, Standardisasi Seeder Jenjang Paket A/B/C Kelas 1-12, UI Toast Global, Searchable Select, Web Push, SIMPIKAT SSO, Penugasan WFH Magang, Penggajian Multi-Peran & Honor Harian Pegawai Rp 25.000, Modul Lembur/Rapat Sesi Flat, & SRS IEEE)  
**Repositori Remote:** `https://github.com/4lliiifffff/pengembangan-presensi-pkbmpikat.git` (Branch: `main`)  

---

## 📊 RINGKASAN PROGRESS KESELURUHAN

```mermaid
pie title Status Fitur & Pengkondisian Sistem
    "Selesai (Completed)" : 62
    "Dalam Proses (In Progress)" : 0
    "Belum Dimulai / Backlog (Pending)" : 5
```

| Kategori | Jumlah Item Roadmap | Selesai (🟢) | Dalam Proses (🟡) | Belum Dimulai (⚪) |
|---|---|---|---|---|
| 1. Keamanan, Infrastruktur & Performa | 8 | 7 | 0 | 1 |
| 2. Core Presensi & Validasi Lokasi | 13 | 12 | 0 | 1 |
| 3. Payroll & Master Honorarium SK | 8 | 8 | 0 | 0 |
| 4. Penjadwalan Sesi Belajar, Reschedule & Jadwal Rutin Siswa (*New*) | 7 | 7 | 0 | 0 |
| 5. Master Data Relasional & Siklus Siswa | 4 | 4 | 0 | 0 |
| 6. Integrasi & Web Push Notifikasi | 5 | 3 | 0 | 2 |
| 7. Executive Dashboard & Analytics | 3 | 2 | 0 | 1 |
| 8. UI/UX Excellence & Responsive Layout | 10 | 10 | 0 | 0 |
| 9. Codebase, Standardisasi & QA | 6 | 6 | 0 | 0 |
| **Tambahan (Infrastruktur Teknis & VCS)** | **3** | **3** | **0** | **0** |
| **TOTAL** | **67** | **62** | **0** | **5** |



---

## 🚀 1. DETAIL PROGRESS BERDASARKAN ROADMAP PENGEMBANGAN

### 1. Keamanan, Infrastruktur & Performa (System Hardening)

#### 1.1 Keamanan Autentikasi & Akses Berkas
- 🟢 **Integrasi Autentikasi Lintas Sistem (SIMPIKAT SSO & JIT Provisioning)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    1. **Koneksi Database Sekunder (`simpikat`):** Menambahkan konfigurasi koneksi `simpikat` di `config/database.php` mengarah ke database `db_simpikat` serta variabel environment pendukung di `.env` dan `.env.example`.
    2. **Service Autentikasi Terdedikasi (`SimpikatAuthService`):** Mengabstraksi pencarian multi-identifier (`nama_pengguna`, `email`, `nomor_nuptk`, `nik`, `nisn`), validasi status akun (`status = 'aktif'`), verifikasi password via standar Bcrypt `Hash::check()`, dan role translation (`super_admin`/`admin` -> `admin`, `tutor` -> `tutor`, `peserta_didik` -> `siswa`).
    3. **Penolakan Edukatif Akun Non-Presensi:** Akun peran `orang_tua` dan `asesor` dari SIMPIKAT dicegah login dengan respon peringatan yang informatif.
    4. **Just-In-Time (JIT) Domain Provisioning & Resolusi Jenjang, Kelas, Tutor, & Kondisi ABK:** Saat autentikasi SIMPIKAT berhasil, sistem secara otomatis melakukan `updateOrCreate` pada tabel `users` lokal serta tabel profil bisnis pendamping (`tutor`, `siswa`, atau `admin`). Khusus siswa, sistem mengekstrak `program_pendidikan` dan `tingkat_kelas` dari database SIMPIKAT dan memetakannya ke 12 kelas terstruktur (`Paket A - Kelas 1-6`, `Paket B - Kelas 7-9`, `Paket C - Kelas 10-12`), menautkan `tutor_id` pembimbing rombel yang relevan, serta mendeteksi kondisi **ABK (Anak Berkebutuhan Khusus / Inklusi)** secara otomatis melalui analisis cerdas pada kolom kesehatan, kelompok belajar, dan riwayat khusus.
    5. **Integrasi Controller & UI:** Menginjeksi service ke `AuthWebController@process` sebagai fallback lapis ke-4 setelah pengecekan lokal NIK, Email, dan variasi No. Absen siswa, serta menyematkan badge informasi dukungan akun SIMPIKAT pada `login.blade.php`.
    6. **Standardisasi Email Murid Resmi Lintas Sistem (`namadepan.nis@pkbmpikat.com`):** Menyelaraskan format alamat email seluruh 70 murid resmi antara SIMPIKAT (`db_simpikat`) dan Sistem Presensi (`pkbc5947_smart`) menggunakan pola `namadepan.nis@pkbmpikat.com` (contoh: `ari.26010101@pkbmpikat.com`), lengkap dengan sinkronisasi `MuridObserver` dan seeder pada kedua repositori.
    7. **Pemisahan Eksplisit Field Identitas (NIK, NIS, NISN, & Username) pada Modul Akun & Murid:** Memisahkan label dan input form yang sebelumnya digabung menjadi field mandiri yang terstruktur di seluruh sistem: (1) Username Login Akun, (2) NIK / NIP / NUPTK Kependudukan/Kepegawaian, (3) Nomor Induk Siswa (NIS 8 digit resmi), dan (4) NISN Dapodik, baik pada modul Manajemen Karyawan/Akun, Modul Murid, maupun Profil Pengguna.
    8. **Penyempurnaan Menyeluruh Fitur Ekspor & Impor Spreadsheet (Akun Pengguna, Tutor, & Murid):** Merevitalisasi modul ekspor-impor Excel agar mencakup seluruh entitas sistem: (1) Modul Akun Terpadu (`KaryawanExport`, `KaryawanImport`, `KaryawanTemplateExport`) yang mendukung seluruh 5 peran (Admin, Kepsek, Tutor, Magang, Murid) lengkap dengan filter aktif & sinkronisasi domain; (2) Modul Murid (`MuridExport`, `MuridImport`, `MuridTemplateExport`) yang kini mencakup NIK KTP/KK, Username login, Email resmi, NIS resmi, dan Status siklus; (3) Standarisasi domain email `@pkbmpikat.com` dan format teks anti-notasi ilmiah.
    6. **Automated QA Suite:** 7 skenario pengujian komprehensif di `tests/Feature/SimpikatIntegrationAuthTest.php` dan 7 pengujian di `tests/Feature/SimpikatSsoAuthTest.php` lulus 100% (79 assertions).
- 🟢 **Upgrade Framework Laravel 13 (v13.31.0)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Memperbarui `composer.json` ke `"laravel/framework": "^13.0"` dan `"laravel/tinker": "^3.0"`, menyelaraskan dependensi `nunomaduro/collision`, serta meregenerasi autoloader sehingga aplikasi berjalan stabil di atas versi Laravel 13 terbaru (v13.31.0).
- 🟢 **Perbaikan Deprecation Warning PHP 8.5**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Memperbarui `config/database.php` pada opsi koneksi `mysql` dan `mariadb` menggunakan pengecekan dinamis `(defined('Pdo\Mysql::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA)` untuk menggantikan konstanta `PDO::MYSQL_ATTR_SSL_CA` yang *deprecated* di PHP 8.5+.
- 🟢 **Mekanisme Rate Limiting Login**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Menambahkan pembatasan percobaan login (maksimal 5 kali per menit per IP/akun) menggunakan Laravel `RateLimiter` dan middleware `throttle:login` di `routes/web.php` & `routes/api.php` untuk mencegah serangan *Brute Force*, dilengkapi respon ramah (pesan peringatan web & HTTP 429 JSON API) serta pembersihan counter saat login berhasil.
- 🟢 **Konfigurasi Reverse Proxy & HTTPS Enforcement**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Menambahkan `$middleware->trustProxies(at: '*')` di `bootstrap/app.php` dan `URL::forceScheme('https')` pada `AppServiceProvider` saat request memiliki header SSL/Proxy (`x-forwarded-proto === 'https'`) untuk mencegah terjadinya *Mixed Content Block* pada PWA dan Web Push Notification di reverse proxy/tunnel.
- 🟢 **Hardening Integritas Presensi & Anti Race Condition (Phase 1 P0)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    1. **Unique Constraint Anti Duplikasi:** Migration `2026_11_11_150000_add_integrity_signal_and_unique_attendance_constraints` menambahkan unique index `presensi_mandiri_unik_harian` (murid_id + tgl_presensi), `presensi_karyawan_unik_harian` (user_id + tgl_presensi), dan `presensi_unik_per_sesi` (tutor_id + murid_id + tgl_presensi + jam_mulai — multi-sesi per hari tetap diizinkan selama jam_mulai berbeda). Migration aman (tidak destruktif, idempotent, portable MySQL/SQLite).
    2. **Row Locking Idempotent:** `Tutor/PresensiFotoController` (clock-in & clock-out), `Murid/MuridPresensiController` (check-in), serta `KaryawanPresensiController` kini melakukan re-verifikasi `lockForUpdate()` di dalam transaksi atomik sehingga dua request paralel tidak dapat menghasilkan baris duplikat.
    3. **Kolom Integritas GPS PresensiKaryawan:** Menambahkan `lokasi_akurasi` & `is_mocked` yang kini diisi pada presensi Karyawan/Magang/Admin/Kepsek sesuai sinyal klien.
  - **Pengujian:** 4 regresi baru di `tests/Feature/AttendanceIntegrityGuardTest.php` (unique constraint murid/karyawan/tutor & fail-closed SSO).
- 🟢 **SSO SIMPIKAT Fail Closed & Rate Limiting Push**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Fallback diam-diam `APP_KEY` pada secret SSO dihapus (`config/auth.php` → hanya `SIMPIKAT_SSO_SECRET`); pada production tanpa secret, verifikasi SSO gagal tertutup (token ditolak) dan generasi token gagal aman. Route `push.subscribe`/`push.unsubscribe` dibatasi `throttle:10,1` dan `push.test` `throttle:3,1`.
- ⚪ **Secure Storage Foto Presensi (Private Storage & Signed URLs)**
  - **Status:** **PENDING**
  - **Rincian Implementasi:** Pemindahan direktori foto presensi sensitif ke `storage/app/private/` dengan pengaksesan via *Temporary Signed URL* yang mewajibkan autentikasi pengguna dan pembatasan waktu akses.

#### 1.2 Manajemen Log & Infrastruktur Server
- 🟢 **Pembersihan & Pengamanan File Error Log**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Membuang file `error_log` liar bawaan server cPanel/Apache, mengalokasikan direktori log ke `storage/logs/`, dan menambahkan pola `error_log` pada `.gitignore` agar tidak mengekspos credential dan log di repositori Git.
- 🟢 **Environment Worker & Config Tuning**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Mengatur `PHP_CLI_SERVER_WORKERS=1` dan `APP_URL=http://localhost` pada file `.env` untuk konsistensi server reloader dan pengujian rute HTTP.
- ⚪ **Penerapan Script Deployment Otomatis (CI/CD Pipeline)**
  - **Status:** **PENDING**
  - **Rincian Implementasi:** Pembuatan script *post-deploy* (misal via GitHub Actions) yang otomatis menjalankan `composer install --no-dev`, `php artisan config:cache`, `php artisan route:cache`, dan `php artisan migrate --force`.

---

### 2. Pengembangan Fitur Inti Presensi (Attendance Core Enhancement)

#### 2.1 Storage Abstraction & Management Foto Presensi
- 🟢 **Abstraksi Storage Disk Public & Model Accessor**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** 
    - Mengabstraksi seluruh controller upload foto (`ProfileController`, `KaryawanController`, `PresensiFotoController`, `KaryawanPresensiController`) menggunakan Laravel `Storage::disk('public')->putFileAs()`.
    - Memindahkan seluruh foto legacy dari `public/uploads/` ke `storage/app/public/uploads/` dan menghapus direktori `public/uploads/` sepenuhnya dari web root.
    - Menambahkan Eloquent Accessors (`$user->foto_url`, `$presensi->foto_mulai_url`, `$presensi->foto_selesai_url`) pada model `User`, `Presensi`, dan `PresensiKaryawan` untuk menjamin 100% *backward compatibility*.

#### 2.2 Workflow Digital Lupa Lapor (Retroactive Attendance Approval)
- 🟢 **Persetujuan Interaktif Kepala Sekolah**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** 
    - Restrukturisasi dan standardisasi nama model menjadi **`PengajuanLupaLapor`** dengan tabel **`pengajuan_lupa_lapor`** (menggantikan nama legacy `Lapor_Lapor` / `lapor__lapors`).
    - Menambahkan status persetujuan (`pending`, `disetujui`, `ditolak`) dan kolom `catatan_kepsek`.
    - Menyempurnakan alur pengajuan oleh Tutor serta persetujuan interaktif oleh Kepala Sekolah.
    - **Otomatisasi Rekap Presensi**: Ketika Kepala Sekolah mengklik "Setujui", sistem secara otomatis melakukan *upsert* (membuat/memperbarui) data kehadiran pada tabel `presensis` (`status = 'hadir'`).

#### 2.3 Validasi Lokasi & Fitur Lanjutan
- 🟢 **Presensi Multi-Moda (Sekolah, Kunjungan Rumah, Online)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** 
    - Menambahkan kolom `moda_pembelajaran` (`sekolah`, `kunjungan_rumah`, `online`) dan `link_daring` pada tabel `presensis`.
    - Mengintegrasikan pemilih moda pembelajaran pada form presensi tutor (`tutor/presensi_foto.blade.php`).
    - **Tatap Muka Sekolah**: Strict Geofencing dari titik sekolah PKBM Pikat.
    - **Kunjungan Rumah (Home Visit)**: Catat titik lokasi GPS kunjungan + foto di rumah murid.
    - **Pembelajaran Online**: Bebas batas radius lokasi + wajib melampirkan foto layar/link ruang pertemuan (Zoom/GMeet).
    - Menambahkan Eloquent Accessor `$presensi->moda_label` untuk kemudahan pelaporan.
- 🟢 **Master Multi-Titik Lokasi Presensi & Pemilihan Tempat Absen Berbasis Radius Dinamis**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Tabel & Model `LokasiPresensi` (`lokasi_presensis`)**: Kolom `nama_lokasi`, `alamat`, `tipe` (`pusat`, `cabang`, `mitra`, `lainnya`), `latitude`, `longitude`, `radius_meter`, dan `is_active`.
    - **CRUD Master Lokasi Admin (`Admin\LokasiPresensiController`)**: Pengelolaan titik-titik cabang/kampus/mitra PKBM Pikat dengan custom radius per titik, toggle status aktif, dan proteksi integritas data.
    - **Pemilih Lokasi Interaktif di Kamera Presensi**: Dropdown `lokasi_presensi_id` pada halaman presensi Tutor, Karyawan, dan Magang.
    - **Validasi Radius Matematis Haversine (`GeofencingService::checkSelectedLokasiRadius`)**: Memverifikasi posisi koordinat pengguna terhadap titik lokasi terpilih. Jika jarak melebihi `radius_meter` titik lokasi tersebut, presensi ditolak dengan alert selisih meter riil.
    - **Automated Feature Test**: 8 skenario komprehensif pada `tests/Feature/LokasiPresensiTest.php`.
- 🟢 **Pembaruan Infrastruktur Peta Leaflet: Bundling Aset Lokal, Tile Dark Mode Mandiri (Bebas API Key & Tanpa Watermark), & Konsolidasi Modul Bersama (`resources/js/leaflet-presensi.js`)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Pembersihan Dependensi CDN Eksternal**: Menghapus seluruh link `<link>` dan `<script>` eksternal `unpkg.com/leaflet@1.9.4` serta asset gambar remote `raw.githubusercontent.com/pointhi/leaflet-color-markers` dari 9 view aplikasi (`siswa`, `tutor`, `magang`, `karyawan`, `admin/lokasi-presensi`, `admin/laporan`, `kepsek/presensi`).
    - **Bundling Mandiri via NPM & Vite**: Menginstall package `leaflet` ke `package.json`, mengimpor style `leaflet/dist/leaflet.css` dan modul `leaflet-presensi.js` langsung ke `resources/js/app.js`, serta mengekspor `window.L = L` agar aplikasi mandiri secara offline.
    - **Resolusi Path Default Marker Icon & Eliminasi HTTP 500 Subpath**: Memperbaiki issue di mana Leaflet default icon mengasumsikan marker asset berada di subpath URL halaman saat ini (`/admin/lokasi-presensi/marker-shadow.png` & `marker-icon-2x.png`). Menaruh salinan fisik aset di `public/images/leaflet/`, mengimpor marker PNG melalui Vite asset resolver dengan `delete L.Icon.Default.prototype._getIconUrl` dan `L.Icon.Default.mergeOptions(...)`, serta memperbarui pemanggilan marker di form Admin Lokasi Presensi (`create`, `edit`, `index`) agar menggunakan `window.createPinIcon('target')`.
    - **Tile Dark Mode Mandiri (Bebas API Key & Tanpa Watermark)**: Menggantikan pemanggilan langsung tile server CartoDB Dark Matter yang memerlukan API Key berbayar/registrasi (mencegah munculnya watermark tulisan *"API KEY REQUIRED carto.com/basemap/apikey"* pada peta). Sistem kini menggunakan OpenStreetMap standar yang di-styling secara dinamis menggunakan filter CSS Dark Mode (`brightness`, `invert`, `contrast`, `hue-rotate`, `saturate`) pada layer `.leaflet-tile` ketika atribut `[data-theme="dark"]` aktif. Tetap menyediakan backward-compatibility jika suatu saat pengguna mendefinisikan `window.CARTO_API_KEY`.
    - **Konsolidasi Modul Bersama (`resources/js/leaflet-presensi.js`)**: Mengeliminasi 100+ baris kode redundan Leaflet di 4 view kamera presensi berbeda (`siswa/presensi_foto.blade.php`, `tutor/presensi_foto.blade.php`, `magang/presensi_foto.blade.php`, `karyawan/presensi_foto.blade.php`) dengan fungsi terpadu `window.createPresensiMap(options)` yang menangani kalkulasi Haversine, akurasi GPS ring, polyline track rute dinamis, multi-lokasi markers, dan fitBounds secara otomatis.
    - **Marker Pin SVG Lokal & Bebas Risiko Broken Asset**: Menggantikan ikon remote dengan `L.divIcon` inline SVG modern (Pin Merah dengan drop shadow untuk target sekolah/gedung, Pin Biru dengan efek animasi pulse ring untuk posisi user, dan Pin Abu-abu untuk alternatif titik presensi).
    - **Styling Kontrol & Popup Peta Mode Gelap**: Menambahkan CSS khusus pada `resources/css/app.css` untuk `.leaflet-container`, kontrol zoom, attribution bar, dan `.leaflet-popup-content-wrapper` agar selaras dengan skema warna gelap aplikasi.

- 🟢 **Kalkulasi Radius Lokasi Sekolah (Rumus Haversine), Live Tracking & Interactive Peta Leaflet**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Membuat service class `App\Services\GeofencingService` dengan fungsi `calculateDistance()` menggunakan **Rumus Haversine** untuk menghitung jarak antara dua pasang koordinat GPS (latitude/longitude) dalam satuan meter, serta method helper `getGoogleMapsDirectionsUrl()` dan `reverseGeocode()`.
    - Menambahkan titik koordinat sekolah PKBM Pikat (`sekolah_lat`, `sekolah_lng`) dan toleransi radius (`radius_meter` = 100m) pada file konfigurasi `config/lokasi.php` dan file environment `.env`.
    - **Live GPS Tracking & Line Track Polyline (`navigator.geolocation.watchPosition` & `L.polyline`)**: Memantau pergerakan pengguna secara realtime saat berjalan/berkendara mendekati sekolah dan menampilkan garis panduan beranimasi putus-putus ke gerbang PKBM Pikat saat berada di luar radius.
    - **Proximity Radar & Auto-Unlock**: Widget jarak interaktif (`.proximityRadarCard`) yang menampilkan sisa meter menuju zona absensi, tombol cepat *"Petunjuk Arah (Google Maps)"*, dan auto-unlock status hijau serta getaran haptic begitu masuk radius 100m.
    - **Interactive Leaflet Map Modal di Rekap Presensi**: Menggantikan iframe statis pada tabel laporan Admin (`admin/laporan/index.blade.php`) dengan peta Leaflet interaktif yang memvisualisasikan titik presensi, titik sekolah, radius geofence, dan garis ukur selisih jarak.
    - Pengujian otomatis komprehensif pada `tests/Feature/GeofencingTest.php`.
- 🟢 **Fitur Kontrol Kamera Lanjutan (Mirror, Switch Camera, Grid 3x3, Flash/Torch)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Mirror Mode (`🪞 Mirror`)**: Pratinjau real-time flip horizontal pada video preview dan penangkapan gambar yang di-flip secara konsisten pada 2D canvas HTML5.
    - **Switch Camera (`🔄 Switch`)**: Beralih secara instan antara Kamera Depan (Selfie) dan Kamera Belakang (Kelas/Siswa).
    - **Grid Komposisi (`📐 Grid 3x3`)**: Overlay garis bantu 3x3 *Rule of Thirds* untuk kerapihan foto presensi.
    - **Deteksi Flash/Torch (`⚡ Flash`)**: Integrasi pengontrol senter perangkat jika didukung oleh browser/kamera.
- 🟢 **Seeder Data Komprehensif Seluruh Role & Skenario Riwayat**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Suite seeder lengkap (`AdminSeeder`, `UserRoleSeeder`, `MagangSeeder`, `KategoriTutorialSeeder`, `SiswaSeeder`, `JadwalSeeder`, `DummyPresensiSeeder`, `LokasiPresensiSeeder`) menggunakan metode `updateOrCreate` untuk keamanan re-seeding tanpa duplikasi data.
- 🟢 **Deteksi Manipulasi GPS (Anti Fake GPS) & Validasi Akurasi Sinyal**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Kolom `lokasi_akurasi` (satuan meter) dan `is_mocked` (boolean) pada tabel `presensis`.
    - **Validasi Provider Palsu**: Implementasi method `validateGpsIntegrity()` pada `GeofencingService` untuk menolak presensi jika lokasi berasal dari aplikasi mock location / Fake GPS.
    - **Batas Toleransi Akurasi (`max_accuracy_meter` = 200m)**: Jika akurasi buruk ($> 200$m) atau $0$m, presensi otomatis ditolak.
- 🟢 **PWA (Progressive Web App) & Offline Mode**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** 
    - **Web App Manifest (`public/manifest.json`)**: Konfigurasi PWA mandiri (`standalone`, theme color `#0B5ED7`).
    - **Service Worker (`public/sw.js`)**: Caching aset statis & offline fallback Network-First Cache-Fallback.
    - **Penyimpanan Lokal IndexedDB (`resources/js/offline-presensi.js`)**: Database `PikatPresensiOfflineDB` dan antrean sync offline otomatis.
- 🟢 **Pengajuan Izin & Sakit Mandiri oleh Tutor**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Tabel `pengajuan_izin_sakit`, formulir mandiri Tutor dengan uploader bukti (PDF/JPG/PNG max 2MB), dan alur approval Kepala Sekolah yang otomatis menyinkronkan status `'izin'`/`'sakit'` pada tabel `presensis`.
- 🟢 **Modul Presensi Khusus Role Karyawan Magang (Mahasiswa Magang / Siswa PKL)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Tabel `magangs`, alur Clock-In/Clock-Out berbasis foto selfie & geofence 100m, dashboard khusus, monitoring admin, dan ekspor Laporan Rekap Presensi Magang ke PDF.
- 🟢 **Penjadwalan Harian & Fitur Work From Home (WFH) Bebas Radius untuk Mahasiswa Magang / PKL**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    1. **Struktur Basis Data Penugasan Harian (`jadwal_kerja_karyawan`)**: Membuat tabel baru berelasi 1:N ke `users` dengan indeks unik `['user_id', 'tanggal']`, kolom `moda_kerja` (`wfo`/`wfh`), `jadwal_kerja_id` (opsional), `keterangan` penugasan, dan audit `created_by`. Menambahkan kolom `is_wfh` (boolean) dan `catatan_wfh` pada tabel `presensi_karyawan`.
    2. **Model & Relasi Eloquent**: Membuat model `App\Models\JadwalKerjaKaryawan` dengan helper `isWfh()`, serta menambahkan relasi `jadwalKerjaKaryawans()` dan helper `jadwalKerjaPadaTanggal()` pada model `User`.
    3. **Modul Pengelolaan Jadwal & WFH oleh Admin (`Admin\MagangJadwalController`)**: Menyediakan antarmuka manajemen jadwal per magang (`admin.magang.jadwal.index`) dengan formulir penetapan tanggal (mendukung single date atau date range rentang tanggal), pemilihan moda WFO/WFH, pemilihan shift, dan catatan penugasan. Dilengkapi tabel riwayat penugasan dan opsi pembatalan/penghapusan.
    4. **Otomatisasi Bypass Radius di Halaman Absensi Magang (`MagangPresensiController`)**:
       - Saat magang mengakses halaman presensi kamera (`magang.presensi.foto`), sistem memeriksa apakah ada jadwal WFH aktif untuk hari ini.
       - Jika WFH aktif: Menampilkan banner notifikasi biru *"Jadwal Work From Home (WFH) Aktif"*, memicu status *Bebas Radius* pada radar Leaflet (`IS_BYPASS_RADIUS = true`), dan meloloskan validasi geofencing (`bypassRadius: true`) pada `GeofencingService::checkSelectedLokasiRadius()`.
       - Jika hari biasa (WFO): Radius geofencing titik lokasi sekolah tetap ditegakkan secara ketat.
    5. **Pencatatan Transaksi & Audit Lengkap**: Koordinat GPS kediaman dan foto selfie magang tetap terekam secara otentik, dengan flag `is_wfh = 1` dan `catatan_wfh` tersimpan di `presensi_karyawan`.
    6. **Tampilan Laporan & Rekap**: Menampilkan badge `WFH` pada tabel riwayat kehadiran magang (`magang/riwayat.blade.php`), monitoring presensi admin (`admin/magang/presensi.blade.php`), dan cetak dokumen PDF (`admin/magang/pdf_presensi.blade.php`).
    7. **Pengujian Otomatis (Automated Feature Tests)**: `tests/Feature/MagangWfhTest.php` dengan 5 skenario komprehensif (100% pass, 21 assertions).
- 🟢 **Model Hibrida Cerdas Kelayakan Absen Pulang Tutor (Smart Check-Out Eligibility - Opsi 3)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Mengeliminasi aturan statis `min(3600 detik)` (1 jam kaku) yang tidak adil bagi sesi belajar berdurasi panjang (misal 2 jam atau 3 jam) maupun sesi 1 jam.
    - Mengimplementasikan `ShiftPresensiService::calculateCheckOutEligibility(Presensi $presensi, ?Carbon $now = null)` berbasis evaluasi hibrida cerdas:
      - **Kondisi A (Target Selesai Jadwal):** Dibuka pada `jam_pulang_rencana` dikurangi 10 menit toleransi kepulangan wajar.
      - **Kondisi B (Durasi Efektif KBM):** Dibuka setelah mengajar minimal 80% dari durasi rencana sejak jam masuk aktual (`jam_mulai`).
      - Gerbang absen pulang terbuka seketika salah satu syarat terpenuhi (*earlier of the two*).
    - Menyelaraskan seluruh komponen: `PresensiFotoController@index` (passing kelayakan & countdown ke Blade), `PresensiFotoController@store` (validasi backend anti bypass), `TutorDashboardController` (sinkronisasi widget dashboard), `tutor/presensi_foto.blade.php`, dan `tutor/dashboard.blade.php`.
    - Memperbaiki bug format string countdown `gmdate('i:s')` (glitch modulo 60) menjadi `sprintf('%02d:%02d')`.
- 🟢 **Bypass Waktu Tunggu Pulang & Pembersihan UI/UX Manajemen (Admin & Kepala Sekolah - Opsi A)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Backend Exemption:** Menghapus batasan waktu tunggu minimal 1 jam (3600 detik) di `KaryawanPresensiController@store` mode `selesai` khusus untuk role `admin` dan `kepala_sekolah`. Pimpinan dapat melakukan checkout sewaktu-waktu tanpa terkunci timer.
    - **Pembersihan Antarmuka:** Menghapus timer countdown `58:39` dan teks redundan `"minimal 1 jam durasi kerja"` pada `resources/views/karyawan/presensi_foto.blade.php`. Menggantikannya dengan kartu status *"Akses Fleksibel Kepulangan Aktif"* serta langsung membuka form foto dan tombol kirim presensi pulang.
- 🟢 **Penanganan Presensi Tanpa Clock-Out Lintas Hari (Fault-Tolerant Check-In & Actionable Warning Banner)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang:** Ketika pengguna (Tutor, Karyawan, atau Magang) lupa melakukan presensi pulang (*checkout*) pada hari H, keesokan harinya (H+1) sistem harus tetap mengizinkan mereka melakukan presensi masuk (*clock-in*) baru tanpa terblokir (*fault-tolerant*), sekaligus memberikan peringatan aktif dan jalur pemulihan data sesi lampau yang belum tuntas.
    - **Backend Detection (`$unclosedPastSession`):**
      - Controller `PresensiFotoController@index` (Tutor), `KaryawanPresensiController@foto` (Karyawan/Admin), dan `MagangPresensiController@foto` (Magang) mendeteksi presensi lampau yang memiliki `foto_mulai` tetapi `foto_selesai` masih kosong pada tanggal sebelum hari ini (`tgl_presensi < $today`).
    - **Actionable Warning Banner di Antarmuka Kamera:**
      - Modul Tutor (`resources/views/tutor/presensi_foto.blade.php`): Menampilkan banner peringatan `.statusBanner` interaktif berisi detail tanggal, nama siswa, dan waktu mulai sesi yang terlewat, mengedukasi bahwa honorarium sesi tersebut belum dapat dicairkan tanpa jam selesai yang valid, serta menyediakan tombol aksi 1-klik *"Ajukan Lupa Lapor Sesi Ini"* dan opsi *"Abaikan & Lanjut Absen"*.
      - Modul Karyawan & Magang: Menampilkan banner peringatan serupa yang terhubung dengan tombol konfirmasi cepat ke Admin/Pembina melalui WhatsApp resmi PKBM Pikat.
    - **Alur Pre-filled Lupa Lapor 1-Klik (`tutor/lupa_lapor.blade.php`):**
      - Menerima parameter URL query (`siswa_id`, `tanggal`, `jam_mulai`) yang secara instan mengisi kolom formulir pengajuan Lupa Lapor tutor, dilengkapi kotak informasi edukatif.
    - **Sinkronisasi Otomatis Jadwal Sesi & Payroll Saat Disetujui:**
      - Pada `PresensiService::syncApprovedAttendance()`, saat Kepala Sekolah menyetujui pengajuan Lupa Lapor, status `JadwalSesi` terkait langsung diselaraskan menjadi `'selesai'` dan diikat dengan `presensi_id`. Sesi tersebut otomatis memenuhi kualifikasi `PayrollService` (`whereNotNull('jam_selesai')`) sehingga honorarium tutor dihitung secara akurat dan tidak hangus.
    - **Pengujian Otomatis Komprehensif:**
      - Menambahkan 5 skenario automated tests di `tests/Feature/UnclosedPresensiHandlingTest.php` yang mencakup toleransi clock-in tutor, karyawan, magang, auto-fill form lupa lapor, serta sinkronisasi status sesi & payroll saat approval kepsek (seluruh assertions lulus 100%).
- 🟢 **Eliminasi Data Dummy & Penyelarasan Jadwal Kerja Fleksibel Operasional PKBM**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang Operasional PKBM:** Pada institusi pendidikan non-formal PKBM Pikat, tutor menyelenggarakan sesi belajar bimbingan secara modular dan berbasis sesi (pagi, siang, sore, malam), bukan jam kerja statis 08:00 - 16:00 WIB. Fallback lama ke shift pagi default memicu penalti keterlambatan fiktif (ratusan menit) saat tabel `jadwal_kerja` di database belum dikonfigurasi.
    - **Penyelarasan Logika Backend (`ShiftPresensiService`):**
      - Menghapus array fallback shift pagi hardcoded dari `getShifts()`; mengembalikan `[]` saat database kosong.
      - Menyesuaikan `detectShift()` agar mengembalikan `null` jika tidak ada shift yang aktif/terdaftar di database.
      - Mengoptimalkan `evaluateCheckIn()`:
        1. **Sesi Terjadwal:** Evaluasi dihitung presisi terhadap jam rencana sesi (`JadwalSesi`).
        2. **Manajemen (Admin & Kepala Sekolah):** Diberikan status `'Jam Kerja Fleksibel (Manajemen)'`, `has_shift = false`, `status_kehadiran = 'tepat_waktu'`, dan `menit_keterlambatan = 0`.
        3. **Tutor Tanpa Sesi Terjadwal:** Diberikan status `'Sesi Belajar Mandiri'`, `has_shift = false`, `status_kehadiran = 'tepat_waktu'`, dan `menit_keterlambatan = 0`.
        4. **Karyawan & Magang Tanpa Shift di DB:** Diberikan status `'Presensi Reguler {Role}'`, `has_shift = false`, `status_kehadiran = 'tepat_waktu'`, dan `menit_keterlambatan = 0`.
    - **Penyelarasan Kontak Resmi & Koordinat PKBM Pikat:**
      - Mengganti fallback nomor WhatsApp admin `6281234567890` menjadi nomor resmi PKBM Pikat `6285156452939` di `.env`, `config/app.php`, dan seluruh view presensi (`tutor`, `karyawan`, `magang`, `siswa`).
      - Menyelaraskan koordinat fallback di `config/lokasi.php` dan controller ke titik riil PKBM Pikat Bandung (`-6.9308526492339295, 107.60746330217363`).
    - **Pembersihan Kartu Shift Antarmuka Kamera:**
      - Memperbarui kartu jadwal pada `resources/views/tutor/presensi_foto.blade.php`, `resources/views/karyawan/presensi_foto.blade.php`, dan `resources/views/magang/presensi_foto.blade.php` dengan pengecekan `!empty($shiftEval['has_shift'])`. Saat berstatus fleksibel, kartu menampilkan jam waktu nyata dan keterangan fleksibilitas tanpa peringatan batas waktu kaku 08:00 WIB.
    - **Pemeliharaan Fitur Pengujian Quick Login:**
      - Fitur Quick Login demo tetap dipertahankan utuh pada `AuthWebController.php`, `resources/views/auth/login.blade.php`, dan `navigasi_atas.blade.php` untuk memfasilitasi kebutuhan pengujian berkelanjutan.
    - **Pengujian Otomatis (QA Suite):**
      - Menambahkan pengujian peran kepemimpinan, tutor mandiri, serta karyawan/magang tanpa shift di `tests/Feature/ShiftPresensiTest.php` (5 test cases, 47 assertions lulus 100%).
- ⚪ **Verifikasi Wajah Otomatis (Face Matching / AI Recognition)**
  - **Status:** **PENDING**
  - **Rincian Implementasi:** Mengintegrasikan pemrosesan AI untuk membandingkan foto presensi tutor secara real-time dengan foto profil master.

---

### 3. Integrasi Manajemen Penggajian & Honorarium Berbasis SK (Payroll System)

#### 3.1 Master Kategori Tutorial & Tarif SK Kepala PKBM
- 🟢 **Master Kategori & Skema Tarif SK Kepala PKBM**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Tabel `kategori_tutorials`, model `KategoriTutorial`, dan seeder 6 kategori master SK (Komunitas 2j, 3j, ABK, Gabungan Rombel, Distance Learning 1,5j & DL ABK).
    - Status **ABK** dikunci di data master Siswa (`siswas.is_abk`).
    - Kolom `durasi_pilihan`, `kategori_tutorial_id`, dan `nominal_honor_snapshot` pada tabel `presensis`.

#### 3.2 Dynamic Resolver & Snapshot Immutability
- 🟢 **Engine Honor Dinamis & Snapshot Finansial (`PayrollService`)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Method `PayrollService::resolveHonorSesi()` otomatis mencocokkan moda, durasi sesi pilihan tutor, status ABK siswa, dan status gabungan rombel $\rightarrow$ mengunci nilai `nominal_honor_snapshot` saat absensi dibuat.
    - **Snapshot Immutability**: Menjamin nominal honor historis yang sudah tersimpan di masa lalu tidak berubah meskipun tarif master diperbarui.
    - **Drop Kolom Legacy**: Menghapus total kolom redundan `tarif_per_jam` dari tabel `siswas` via migrasi bersih.

#### 3.3 Slip Gaji Digital & Rekapitulasi Anggaran
- 🟢 **Ekspor Slip Gaji PDF & Rekapitulasi Anggaran**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Tampilan slip gaji web dan PDF (`slip_pdf.blade.php`), rekapitulasi anggaran bulanan admin, dan broadcast pengumuman payroll via Web Push Notification.

#### 3.4 Dinamisasi Jenis Layanan & Proteksi Relasi Menyeluruh (Admin Lifecycle)
- 🟢 **Konfigurasi Jenis Layanan Dinamis & Perlindungan Relasi Berlapis**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Validasi Dinamis Tanpa Batas:** Mengganti validasi kaku `in:komunitas,dl,lainnya` di `KategoriTutorialController` menjadi string fleksibel (`max:50`) dengan sanitasi otomatis. Admin bebas mendaftarkan jenis layanan baru (misal: *Homeschooling*, *Kursus Vokasi*, *Bimbingan Intensif*, dsb.).
    - **Penyelarasan Style & Responsivitas Mobile Form (`create.blade.php` & `edit.blade.php`):**
      - Mengadopsi struktur tata letak terstandarisasi: `.form-card-container`, `.form-grid-responsive`, `.form-field-wrapper`, dan `.field-help-text`.
      - Menggunakan label modern `.filterFieldLabel` dengan kontras tinggi di mode terang maupun mode gelap.
      - Antarmuka dinamis dilengkapi `<datalist id="listJenisLayanan">` dan tombol tag rekomendasi cepat (*Quick Tag Pills*).
      - Saklar status aktif, klasifikasi ABK, dan rombel gabungan diselaraskan menggunakan komponen `.checkbox-toggle-card` dengan area klik ramah jempol.
      - Menambahkan banner informatif `.info-callout-box` di halaman edit (menampilkan metrik penggunaan sesi, jadwal sesi, dan jadwal rutin) dan halaman create (edukasi penguncian tarif snapshot finansial).
      - Menyelaraskan tombol aksi footer `.form-action-footer` (`.btnOutline` dan `.profileBtnPrimary`) dengan penataan *full-width* responsif pada breakpoint ponsel ($\le 640$px).
    - **Proteksi Integritas Relasi Berlapis (Dual-Layer Protection):** Penghapusan kategori layanan yang telah memiliki keterikatan dengan `presensis`, `jadwal_sesis`, atau `jadwal_rutins` secara otomatis dicegah dari penghapusan fisik dan dialihkan menjadi status **Non-Aktif** (`is_aktif = false`). Kategori seketika hilang dari formulir pembuatan jadwal baru, namun seluruh arsip riwayat presensi dan slip gaji masa lalu tetap aman 100%. Kategori yang belum pernah dipakai tetap dapat dihapus permanen.
    - **Pewarisan Kategori Langsung ke Presensi:** `PresensiFotoController` memprioritaskan kategori SK yang melekat pada sesi terjadwal (`jadwalSesi->kategori_tutorial_id`) saat tutor absen masuk, sehingga layanan baru apa pun langsung terhitung akurat pada payroll.
    - **Design System Badge:** Penambahan kelas CSS `.badge-layanan-custom` dan accessor model `$kategori->jenis_layanan_badge_class` serta `$kategori->jenis_layanan_label`.
    - **Testing Suite:** Feature test `test_admin_can_create_custom_dynamic_jenis_layanan_and_delete_protection` lulus di `DynamicKategoriTutorialPayrollTest.php`.

#### 3.5 Interoperabilitas & Ekspor Rekonsiliasi Penggajian SIMPIKAT
- 🟢 **Ekspor Rekonsiliasi Presensi Mengajar & Kas Pegawai ke SIMPIKAT (JSON & CSV)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Penambahan method `formatForSimpikat` pada `PayrollService` yang menyusun payload sesi mengajar terpadu: `tanggal`, `jenis` (`komunitas`/`dl`/`rapat`), `durasi_menit`, `durasi_jam`, `is_abk`, `jumlah_rombel`, `jumlah_murid`, `nominal_honor`, `kategori_nama`, dan `keterangan` (daftar murid hadir serta sesi lembur/rapat yang disetujui).
    - Penambahan method `formatPegawaiForSimpikat` pada `PayrollService` untuk menyusun rekapitulasi kas pengeluaran honor pegawai (kehadiran harian Rp 25.000/hari dan lembur pegawai).
    - Penambahan controller endpoint: `exportSimpikatJson`, `exportSimpikatCsv`, `exportPegawaiSimpikatJson`, dan `exportPegawaiSimpikatCsv` pada `PayrollController`.
    - Integrasi tombol aksi 'Ekspor SIMPIKAT (JSON)' dan 'Ekspor SIMPIKAT (CSV)' pada rincian slip gaji tutor dan Tab Honor Pegawai (`admin/payroll/index.blade.php`).
    - Penyelarasan parser dan service di sistem SIMPIKAT (`PenggajianAdminController@importPresensi`, `PenggajianTutorService@importDurasiMengajarPresensi`, dan `KeuanganAdminController@importKasPegawaiPresensi`) sehingga SIMPIKAT membaca dan memetakan sesi KBM ke Poin 1 & 2 SK, sesi rapat/lembur ke Poin 7 SK, serta total honor pegawai ke Buku Kas Umum kategori `Gaji Staf Tata Usaha & Karyawan`.
    - Automated test suite `PayrollSimpikatExportTest` (3 tests, 28 assertions) lulus 100%.

#### 3.6 Penggajian Multi-Peran, Honor Kehadiran Harian Pegawai (Rp 25.000/hari) & Modul Lembur/Rapat Sesi Flat
- 🟢 **Penggajian Multi-Peran Pegawai (Admin & Kepsek) dan Presensi Lembur/Rapat Flat**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Skema Database & Migrasi:**
      - Menambahkan kolom `users.honor_harian` (decimal 12,2 unsigned, default 25000.00) sebagai tarif honor kehadiran harian personal pegawai.
      - Tabel `kategori_lembur` (kode, nama_kategori, tarif_default, is_active).
      - Tabel `kegiatan_lembur` (kategori_lembur_id, judul_kegiatan, deskripsi, tanggal, jam_mulai_rencana, jam_selesai_rencana, nominal_honor_sesi, target_role, status, created_by).
      - Tabel `presensi_lembur` (kegiatan_lembur_id, user_id, tanggal, jam_mulai, jam_selesai, foto_bukti, nominal_honor_sesi, status_approval, disetujui_oleh, catatan_approval, payroll_item_id).
      - Perluasan skema `payroll_items` dengan kolom `jenis_item` (`kbm`, `kehadiran_harian`, `lembur_rapat`), `user_id`, `presensi_lembur_id`, dan `keterangan`.
    - **Service Layer Multi-Role (`LemburService` & `PayrollService`):**
      - `LemburService` menangani pembuatan agenda rapat, auto-assign peserta, clock-in/out presensi lembur, verifikasi cepat admin/kepsek, dan rekapitulasi sesi lembur.
      - `PayrollService::calculatePegawaiPayroll()` menghitung honor kehadiran harian sah (`Rp 25.000 x hari hadir sah`) dan sesi rapat/lembur disetujui (`nominal_honor_sesi flat per sesi`).
      - `PayrollService::calculateTutorPayroll()` mengonsolidasikan honor KBM berbasis SK dan honor sesi lembur/rapat.
      - Snapshot immutability pada `generateDraftPeriod()` dan lock period multi-peran.
    - **Antarmuka Pengelolaan Lembur & Rapat (Admin & Kepsek):**
      - Controller `Admin\LemburController` dan views `admin/lembur/index.blade.php`, `create_rapat.blade.php`, `kategori.blade.php` di bawah rute `admin.lembur.*` dan `kepsek.lembur.*`.
      - Fitur buat agenda rapat guru/dinas dengan auto-enroll peserta aktif dan nominal sesi flat.
    - **Antarmuka Presensi Lembur Tutor & Pintasan Navigasi Bawah:**
      - Controller `Tutor\TutorLemburController` dan view `tutor/lembur.blade.php` untuk melihat agenda, absen masuk/selesai rapat, dan memantau persetujuan.
      - Pintasan menu *"Lembur / Rapat"* pada bottom drawer navigasi mobile Tutor, Admin, dan Kepala Sekolah.
    - **Antarmuka Payroll Tab Switcher & Slip Gaji PDF Multi-Peran:**
      - Tab switcher di `admin/payroll/index.blade.php`: **Honor Mengajar Tutor (KBM)** dan **Honor Pegawai (Admin & Kepsek)**.
      - Template dan unduh Slip Gaji PDF resmi Pegawai & Pimpinan (`admin/payroll/slip_pegawai_pdf.blade.php` via route `admin.payroll.pegawai.slip-pdf`).
      - Pembaruan slip PDF Tutor (`slip_pdf.blade.php`) dan halaman payroll mandiri Tutor (`tutor/payroll.blade.php`) menampilkan rincian KBM dan sesi lembur/rapat secara transparan.
    - **Testing Suite Komprehensif:** 22 automated feature & unit tests (`PayrollLemburSchemaTest`, `LemburServiceTest`, `PayrollMultiRoleEngineTest`, `AdminLemburManagementTest`, `TutorLemburActionTest`, `PayrollMultiRoleSlipAndExportTest`) lulus 100% (74 assertions).

---

### 4. Penjadwalan Sesi Belajar & Sesi Pengganti (*Make-Up Class / Reschedule*)

#### 4.1 Database & Relasi Jadwal Sesi
- 🟢 **Tabel `jadwal_sesis` & Model `JadwalSesi`**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Migrasi `2026_09_17_000005_create_jadwal_sesis_table.php` dan Model `JadwalSesi.php`.
    - Kolom lengkap: `tutor_id`, `siswa_id`, `kategori_tutorial_id`, `jadwal_kerja_id`, `tanggal_rencana`, `jam_masuk_rencana`, `jam_pulang_rencana`, `durasi_jam`, `jenis_sesi` (`reguler`, `pengganti`, `tambahan`, `ujian`), `status` (`terjadwal`, `berlangsung`, `selesai`, `dibatalkan`), `tanggal_asli`, `alasan_penggantian`, `catatan`, dan `presensi_id`.
    - Relasi `hasMany(JadwalSesi::class)` pada model `Tutor` dan `Siswa`, serta `belongsTo(JadwalSesi::class)` pada `Presensi`.

#### 4.2 Evaluasi Jam Masuk Fleksibel Sesi Pengganti
- 🟢 **Evaluasi Presensi Terhadap Jam Rencana Sesi (`ShiftPresensiService`)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Method `ShiftPresensiService::evaluateCheckIn()` menerima objek `?JadwalSesi $jadwalSesi`.
    - Ketika tutor melakukan presensi untuk sesi pengganti (misal jam 14:00), evaluasi keterlambatan dan toleransi dihitung presisi terhadap jam target sesi tersebut, bukan dipaksa menggunakan jam shift pagi default (07:30).

#### 4.3 Antarmuka Kalender Bulanan & Modal Jadwal Pengganti
- 🟢 **Manajemen Kalender & Sesi Pengganti Tutor (`JadwalSesiController`)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Controller `JadwalSesiController.php` dengan rute `tutor.jadwal-sesi.*` (`index`, `store`, `update`, `destroy`).
    - Halaman kalender interaktif bulanan (`tutor/jadwal_sesi/index.blade.php`), kartu sesi mobile responsif, dan modal popup `Buat Jadwal Pengganti`.
    - Tab switcher pada agenda tutor (`tutor/jadwal.blade.php`): Sesi Belajar Murid & Agenda Pengumuman Sekolah.
    - Integrasi kartu sesi aktif pada pratinjau kamera presensi (`tutor/presensi_foto.blade.php`), dengan auto-link & auto-complete sesi saat presensi dikirim.

#### 4.4 Penyelarasan Bottom Navigation Bar & Drawer
- 🟢 **Penyelarasan Navigasi Bawah Tutor & Drawer Tambahan**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Item ke-4 Bottom Nav Tutor (`navigasi_bawah_tutor.blade.php`) diarahkan langsung ke `route('tutor.jadwal-sesi.index')` dengan indikator aktif cerdas untuk seluruh sub-rute `tutor.jadwal*`.
    - Drawer menu "Lainnya" dilengkapi kartu cepat Agenda PKBM, Slip Payroll, Pengajuan Izin, Lupa Lapor, dan Profil Saya.

#### 4.5 Arsitektur Penuh Role Siswa, Single Check-In & Modul Jadwal Belajar
- 🟢 **Sistem Presensi Mandiri Siswa (Single Check-In)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Alur presensi siswa disederhanakan menjadi 1x check-in masuk harian (selfie kamera + validasi radius geofencing sekolah PKBM tanpa countdown 15 menit pulang).
    - Status harian siswa di controller `SiswaDashboardController.php` berbasis 2-state (`belum` vs `selesai`).
    - Otomatis menghubungkan status kehadiran siswa di tabel `jadwal_sesis` (`status_kehadiran_siswa = 'hadir'`) saat presensi mandiri disimpan.
- 🟢 **Modul Jadwal & Agenda Kalender Siswa (`siswa.jadwal`)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Method `SiswaDashboardController::jadwal(Request $request)` dan view `resources/views/siswa/jadwal.blade.php`.
    - Kalender bulanan interaktif (`.agendaHeaderCard`, `.agendaMonthGrid`) dengan penanda dot event gabungan (sesi belajar KBM murid bersama tutor + agenda pengumuman resmi PKBM).
    - Daftar card detail sesi tutorial belajar (jam sesi, nama tutor pengajar, mapel/kategori tutorial, shift, dan status kehadiran siswa).
- 🟢 **Penyelarasan Bottom Navigation Bar Siswa & Drawer Cepat**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Slot ke-4 Bottom Nav Siswa (`navigasi_bawah_siswa.blade.php`) diarahkan langsung ke `route('siswa.jadwal')` dengan ikon kalender.
    - Drawer menu "Lainnya" diperbarui dengan 4 kartu menu cepat: Profil Siswa, Jadwal & Agenda, Rekap Kehadiran, dan Presensi Mandiri.
    - Penambahan tautan pintas "Lihat Kalender" dan "Lihat Semua" pada dashboard siswa.

#### 4.6 Master Jadwal Rutin KBM Siswa Tertentu & Smart Presensi Time-Gating
- 🟢 **Master Template Berulang, Generator Otomatis, & Smart Time-Gating Siswa**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Database & Model:** Migrasi `2026_09_18_000001_create_jadwal_rutins_table.php`, Model `app/Models/JadwalRutin.php`, serta relasi `jadwalRutins()` pada model `Siswa` dan `Tutor`. Menambahkan `jadwal_rutin_id` pada tabel `jadwal_sesis`.
    - **Generator Engine:** Service `app/Services/JadwalRutinService.php` untuk auto-generation sesi KBM 1-4 minggu ke depan, deteksi otomatis hari libur/cuti sekolah dari tabel `jadwals`, serta sinkronisasi dinamis perubahan master.
    - **Scheduler Otomatis:** Artisan command `php artisan jadwal:generate-sesi` terpasang di Laravel Console Scheduler (`routes/console.php`) berjalan mingguan setiap Minggu pukul 23:00 WIB.
    - **Admin Management Panel (`admin/jadwal_rutin`):** Controller `Admin\JadwalRutinController.php` dengan halaman `index`, `create`, `edit` di `resources/views/admin/jadwal_rutin/`, modal cepat generator kalender, dan tautan di drawer navigasi admin.
    - **Standardisasi UI/UX & Mobile Responsiveness (`jadwal_rutin`):**
      - **Daftar Master (`index.blade.php`):** Menerapkan arsitektur ganda tabel responsif desktop (`.table-responsive-desktop`) dan kartu informasi mobile (`.mobile-card-list` & `.data-mobile-card`). Di layar ponsel ($\le 768$px), tabel bertransformasi menjadi card informatif yang menyajikan nama siswa, kelas, tutor, hari, jam belajar, durasi, status aktif, dan tombol aksi (pause/aktifkan, edit, hapus) secara ergonomis. Filter pencarian diselaraskan menggunakan `.laporanFilterCard` dan `.laporanFilterGrid`.
      - **Formulir Responsif (`create.blade.php` & `edit.blade.php`):** Menggantikan inline grid 2 & 3 kolom yang sempit di mobile dengan class `.form-card-container` dan `.form-grid-responsive`. Mengadopsi `.info-callout-box` untuk catatan time-gating 30 menit, `.checkbox-toggle-card` untuk switch status/generator, serta `.form-action-footer` untuk tombol aksi yang otomatis full-width dan bertumpuk nyaman di layar kecil.
      - **Badge Hari Belajar Terstandarisasi (`app.css`):** Mengimplementasikan style class `.badge-hari-senin` hingga `.badge-hari-minggu` dengan palet warna harmonis dan dukungan mode gelap (`[data-theme="dark"]`).
      - **Modal Generator Sesi Elegan:** Menggunakan `.app-modal-card` dengan backdrop blur, scrollable height (`max-height: calc(100dvh - 32px)`), dan tombol close responsif.
    - **Desentralisasi Penjadwalan Mandiri oleh Tutor (Admin Tidak Wajib Membuat):**
      - **Alur Kesepakatan Mandiri:** Admin tidak lagi diwajibkan menyusun jadwal rutin KBM. Tutor dan Siswa dapat menyepakati jadwal secara langsung, lalu Tutor menginput jadwalnya sendiri melalui portal Tutor (`tutor/jadwal-sesi`).
      - **Modal Terpadu 2-in-1 (`modalJadwalBaru`):** Menyediakan segmented toggle interaktif:
        1. *Ulangi Setiap Minggu (Jadwal Rutin):* Mengisi hari belajar, jam, dan tanggal batas akhir (`berlaku_sampai`). Sesi di-generate otomatis terus berlanjut hingga tanggal/bulan terakhir yang ditentukan tutor (tidak terbatas 4 minggu). Jika dikosongkan, default ke rolling 4 minggu ke depan.
        2. *Hanya Tanggal Ini (Sesi Sekali / Pengganti):* Hanya membuat 1 sesi tunggal di kalender untuk tanggal tertentu tanpa membuat template mingguan berulang.
      - **Tab Manajemen Pola Rutin Tutor:** Tab navigasi di halaman kalender tutor ("Pola Rutin Saya") menampilkan ringkasan seluruh pola rutin mingguan yang dibuat tutor, lengkap dengan tombol jeda/aktifkan dan hapus pola rutin secara mandiri.
    - **Mekanisme Reschedule Sesi Terstruktur (Opsi 2 - Audit Trail Preserved):**
      - Ketika Tutor berhalangan atau menyepakati jadwal pengganti, sesi lama pada tanggal berhalangan **tidak dihapus/ditimpa**, melainkan diperbarui statusnya menjadi `'dibatalkan'` disertai pencatatan riwayat alasan pembatalan (`alasan_penggantian`).
      - Sesi baru di-generate sebagai sesi pengganti bertipe `'pengganti'` dengan mengisi kolom `tanggal_asli` mengacu ke tanggal sesi yang digantikan serta menyertakan alasan.
      - Perlindungan audit & payroll: Sesi yang sudah berstatus `'selesai'` atau sudah memiliki kaitan presensi (`presensi_id`) **terkunci rapat** dan tidak dapat di-reschedule.
      - Notifikasi otomatis: Sistem mengirimkan Web Push Notification instan ke perangkat siswa saat sesi berhasil dijadwalkan ulang.
    - **Peleburan Halaman `/tutor/jadwal` ke dalam `/tutor/jadwal-sesi` (Tab 3: `tab=agenda`):**
      - **Single Source of Truth:** Seluruh kalender akademik dan pengumuman sekolah resmi PKBM dari tabel `jadwals` telah dilebur menjadi **Tab 3 ("Agenda & Pengumuman PKBM")** di `/tutor/jadwal-sesi`. Tidak ada lagi dua halaman kalender yang membingungkan tutor.
      - **Backward Compatible Redirect:** Rute `route('tutor.jadwal')` pada `TutorDashboardController::jadwal` dialihkan via `RedirectResponse` langsung ke `route('tutor.jadwal-sesi.index', ['tab' => 'agenda'])` dengan mempertahankan parameter tanggal, sehingga tautan lama, riwayat browser, dan bookmark tidak pernah rusak.
      - **Pembersihan View Usang:** File view fisik `resources/views/tutor/jadwal.blade.php` telah dihapus sepenuhnya dari repositori.
      - **Navigasi Bawah Tutor:** Tautan pintas Agenda PKBM pada drawer "Lainnya" (`navigasi_bawah_tutor.blade.php`) diperbarui langsung mengarah ke `route('tutor.jadwal-sesi.index', ['tab' => 'agenda'])`.
    - **Penyelarasan Style & Tab Navigasi Terpadu:**
      - **Tab Navigasi Terpadu (`.calendarNavTabsContainer`):** 3 tab terintegrasi modern:
        1. *Kalender Sesi Belajar* (`tab=kalender`, dengan indikator sesi hari ini).
        2. *Pola Rutin Saya* (`tab=rutin`, dengan badge jumlah pola aktif).
        3. *Agenda & Pengumuman PKBM* (`tab=agenda`, dengan badge jumlah agenda sekolah).
      - **Header Action Dinamis & Eliminasi Redundansi Tombol:**
        - Header card pada `tutor/jadwal_sesi/index.blade.php` menyesuaikan diri secara cerdas berdasarkan tab yang aktif:
          - Saat tab *"Pola Rutin Saya"* aktif: Header menampilkan label *"MASTER POLA BERULANG"*, judul *"Pola Rutin Mengajar"*, deskripsi pola berulang, serta tombol header tunggal `+ Tambah Pola Rutin` (memanggil `bukaModalJadwalBaru(true)`).
          - Saat tab *"Agenda & Pengumuman PKBM"* aktif: Header menampilkan label *"AGENDA RESMI & PENGUMUMAN"*, judul *"Agenda KBM & Libur Sekolah"*, serta tombol header tunggal `+ Buat Jadwal Belajar` (memanggil `bukaModalJadwalBaru(false)`).
          - Saat tab *"Kalender Sesi Belajar"* aktif: Header menampilkan label *"PERENCANAAN KBM & RESCHEDULE"*, judul *"Jadwal Sesi & Pengganti"*, serta tombol header tunggal `+ Buat Jadwal Belajar` (memanggil `bukaModalJadwalBaru(false)`).
        - Tombol redundan inline *"Tambah Pola Rutin"* di dalam body daftar pola rutin dihapus, menyisakan antarmuka yang bersih dan terorganisir.
      - **Optimalisasi Responsivitas Mobile Penuh:**
        - Menambahkan media query pada `resources/css/app.css` untuk `.calendarNavTabsContainer`, `.calendarNavTab`, dan `.calendarNavBadge` pada breakpoint $\le 640$px dan $\le 480$px (padding rapat, scrolling horizontal mulus tanpa scrollbar visual, touch target ergonomis).
        - Skala ukuran titik multi-event kalender (`.agendaDotSesi` & `.agendaDotAgenda`) disesuaikan menjadi 4.5px pada ponsel agar tidak berdesakan di dalam sel hari.
        - Kontainer aksi footer kartu data mobile (`.dmc-actions` & `.dmc-footer`) dioptimalkan untuk layar ponsel $\le 480$px agar tombol aksi (`.profileBtnPrimary`, `.btn-table-action`, `.smallBtn`) membungkus secara proporsional dan tidak terpotong.
      - **Standardisasi Lebar Kontainer (`max-w-4xl`):** Menghilangkan *layout jumping/shift* saat berpindah tab dengan menyeragamkan batas lebar layout desktop menjadi `max-w-4xl px-0 mx-auto pb-6`.
      - **Kalender Multi-Dot Interaktif:** Grid kalender bulanan menampilkan penanda ganda: titik biru (`.agendaDotSesi`) untuk sesi belajar murid dan titik amber (`.agendaDotAgenda`) untuk agenda/libur resmi PKBM. Legenda kalender di bawah grid diperbarui menampilkan kedua jenis penanda tersebut.
      - **Penyelarasan Desain Bottom Section (Banner & Empty State) Lintas 3 Tab:**
        - Seluruh tab (Tab 1 Kalender, Tab 2 Rutin, Tab 3 Agenda) kini mengadopsi bahasa visual dan komponen penataan yang harmonis dan seirama:
          1. **Active Data Container (`.agendaBannerBox`):** Saat terdapat data sesi/pola/kegiatan, data dibungkus dalam wadah bergradien lembut dan border 1px yang menaungi `.agendaBannerHeader`. Header memuat badge status dinamis (misal *Sesi KBM Hari Ini / Terjadwal* untuk Tab 1, *Master Pola Rutin* bertema emerald untuk Tab 2, dan *Agenda Resmi Terjadwal* untuk Tab 3), live counter item, serta keterangan tanggal atau status berulang.
          2. **Empty State Seragam (`.emptyAgendaBox`):** Saat tidak ada data, seluruh tab menampilkan kartu berbingkai *dashed border* 1.5px, wadah ikon melayang 48px dengan aksen pastel sesuai tema tab (`school-outline` untuk kalender, `repeat-outline` untuk rutin, `calendar-clear-outline` untuk agenda), judul bold informatif, deskripsi jelas, dan tombol aksi utama (*primary call-to-action*) yang memudahkan pengguna langsung bertindak.
      - **Integrasi Informasi Detail Tanggal:**
        - Pada kalender *Jadwal-Sesi* (Tab 1): banner peringatan agenda sekolah (`.agendaNoticeBox`) dilengkapi tautan cepat beralih langsung ke Tab 3.
        - Pada kalender *Agenda PKBM* (Tab 3): ringkasan sesi murid (`.sesiSummaryBox`) dilengkapi tautan cepat beralih langsung ke Tab 1.
      - **Penyelarasan Sub-Navigasi Admin:** Menerapkan komponen tab serupa pada panel Admin untuk menghubungkan *Kalender Agenda Sekolah* (`admin.jadwal.index`) dan *Master Jadwal Rutin Siswa* (`admin.jadwal-rutin.index`).
    - **Smart Presensi Time-Gating Siswa:** Proteksi form presensi masuk siswa di `SiswaPresensiController` (kamera & tombol absen terkunci jika bukan hari KBM atau sebelum H-30 menit jam mulai sesi), dilengkapi kartu status dan *live countdown timer* JavaScript pada view `resources/views/siswa/presensi_foto.blade.php`.
    - **Database Seeder Otomatis:** Seeder `JadwalRutinSeeder.php` yang terdaftar pada `DatabaseSeeder.php` untuk menginisialisasi pola master mingguan siswa-tutor dan menghasilkan 30 sesi kalender siap pakai untuk 4 minggu ke depan tanpa menyentuh data presensi.
    - **Testing Suite:** `tests/Feature/JadwalRutinAndPresensiGatingTest.php` (7 test cases) dan `tests/Feature/TutorJadwalMandiriTest.php` (6 test cases, termasuk pengujian tab agenda dan redirect legacy route) lolos 100%. Total 141 tests (602 assertions) PASSED.

#### 4.7 Perbaikan Perhitungan Kehadiran Siswa (Anti Double-Counting Distinct Days)
- 🟢 **Penyelarasan Statistik Kehadiran Siswa (Dashboard & Profil)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Akar Masalah:** Sebelumnya, saat murid melakukan absen mandiri (`presensi_mandiri_siswas`) dan tutor mencatat sesi kelas (`presensis`) di hari yang sama, total hadir dihitung dengan penjumlahan aritmatika sederhana ($1 + 1 = 2$).
    - **Penyelesaian Backend (`SiswaDashboardController`):** Menghitung total hadir bulanan (`$totalHadirBulanIni`) dan total keseluruhan di profil (`$totalHariHadir`) menggunakan penggabungan tanggal unik (`DISTINCT` dates via `pluck('tgl_presensi')->unique()`). Jika pada tanggal yang sama murid absen mandiri dan tutor mengabsen sesi, sistem menghitungnya tepat sebagai 1 Hari Hadir.
    - **Penyelarasan UI (`dashboard.blade.php` & `profil.blade.php`):** Dashboard tetap menampilkan transparansi rincian ("Absen Mandiri", "Sesi Kelas", dan "Total Hadir" berbasis hari aktif unik), sedangkan profil menampilkan rincian "Hari Hadir", "Absen Mandiri", dan "Sesi Kelas".
    - **Automated Testing:** Penambahan feature test `test_dashboard_attendance_counts_unique_days_preventing_double_count` di `tests/Feature/SiswaRoleAndPresensiTest.php`. Total suite lulus 133 tests (554 assertions).

#### 4.8 Perbaikan Countdown Timer Absen Pulang (Eliminasi Desimal Microsecond)
- 🟢 **Standardisasi Integer Sanitization pada Countdown Timer Multi-Role**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Akar Masalah:** Perhitungan selisih detik (`$jamMulaiDt->diffInSeconds($nowDt, false)`) pada Carbon dapat mengembalikan angka bertipe `float` dengan presisi microsecond (misal `3324.038773...`). Saat dioperasikan dengan modulo JavaScript (`totalSec % 60`), JavaScript menghasilkan sisa bagi desimal panjang (`24.03877300000022`), sehingga teks countdown menampilkan `55:24.03877300000022`.
    - **Penyelesaian Backend & Blade:** Melakukan *explicit integer casting* `(int)` pada kalkulasi `$diffDetik` dan `$sisaDetik` di `PresensiFotoController`, `TutorDashboardController`, serta Blade views.
    - **Penyelesaian JavaScript Timer:** Menggunakan `Math.floor(totalSec)` dan `Math.floor(totalSec % 60)` di script browser timer pada halaman presensi Tutor, Magang, Karyawan, serta dashboard Tutor sehingga hitungan mundur selalu bulat dan mulus berformat `MM:SS`.

#### 4.9 Perbaikan Siklus Status Sesi KBM & Eliminasi Lock-Out Presensi Siswa
- 🟢 **Eliminasi Lock-Out Presensi Mandiri Siswa Pasca-Check-In Tutor**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Akar Masalah:** Ketika tutor melakukan presensi masuk (clock in), controller tutor sebelumnya langsung meng-update `jadwal_sesis.status` menjadi `'selesai'` (prematur). Di sisi siswa, `SiswaPresensiController::store()` dan blade `siswa.jadwal` menggunakan filter kaku `where('status', 'terjadwal')`. Akibatnya, saat siswa ingin melakukan presensi mandiri, query gagal menemukan sesi dan memblokir siswa dengan peringatan *"Presensi tidak dapat dilakukan karena Anda tidak memiliki jadwal KBM yang aktif hari ini."*
    - **Perbaikan Transisi Status Sesi Tutor (`Tutor\PresensiFotoController`):**
      - Saat tutor absen masuk (`mode === 'mulai'`), status `jadwal_sesis` di-update menjadi `'berlangsung'`.
      - Saat tutor absen pulang (`mode === 'selesai'`), status `jadwal_sesis` di-update menjadi `'selesai'`.
    - **Perbaikan Validasi Presensi Siswa (`SiswaPresensiController`):**
      - Pengecekan `$todaySesi` pada method `store()` diselaraskan dengan method `foto()`, yaitu mencari sesi dengan `where('status', '!=', 'dibatalkan')` dan memprioritaskan sesi yang belum diabsen mandiri oleh siswa (`presensi_siswa_id IS NULL` atau `status_kehadiran_siswa != 'hadir'`).
      - Auto-link sesi ke `presensi_mandiri_siswas` diperbarui dengan `where('status', '!=', 'dibatalkan')`.
    - **Penyelarasan Tampilan Jadwal Siswa (`resources/views/siswa/jadwal.blade.php`):**
      - Menambahkan badge status `'Sedang Berlangsung'` (badge layanan DL) saat `status === 'berlangsung'`.
      - Tombol *"Absen Masuk Sekarang"* tetap dapat diakses oleh siswa selama sesi hari ini berstatus bukan `'dibatalkan'` dan siswa belum melakukan presensi mandiri.
    - **Pengujian Otomatis:**
      - Feature test baru `test_siswa_can_presensi_mandiri_even_if_tutor_already_clocked_in_session` di `tests/Feature/SiswaRoleAndPresensiTest.php`.
      - Pembaruan skenario transisi dua tahap pada `test_presensi_masuk_auto_links_and_completes_jadwal_sesi` di `tests/Feature/JadwalSesiPenggantiTest.php`.
      - Seluruh suite pengujian aplikasi (134 tests, 562 assertions) lulus 100%.

#### 4.10 Penanda Keterlambatan Presensi Mandiri Siswa (Batas Waktu Toleransi KBM)
- 🟢 **Evaluasi Batas Toleransi, Pencatatan Keterlambatan & Tampilan Status Siswa**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Database Migration:** Migrasi `2026_09_18_000002_add_status_kehadiran_to_presensi_mandiri_siswas_table.php` menambahkan kolom `status_kehadiran` (`tepat_waktu`, `terlambat`, `lebih_awal`) dan `menit_keterlambatan` pada tabel `presensi_mandiri_siswas`.
    - **Model `PresensiMandiriSiswa`:** Menambahkan `$fillable`, casting integer `menit_keterlambatan`, helper `isTerlambat(): bool`, dan accessor `status_kehadiran_label`.
    - **Evaluasi Dinamis di Controller (`SiswaPresensiController`):**
      - Pada `foto()`, sistem mengevaluasi `$todaySesi` terhadap jam saat ini (`$now`) dengan batas toleransi 30 menit (`$todaySesi->jadwalKerja->tolerance_minutes ?? config('presensi_sk.tolerance_minutes', 30)`). Menghasilkan array `$sesiEval` yang dikirim ke view.
      - Pada `store()`, sistem menghitung status keterlambatan aktual saat data disimpan, mencatat `status_kehadiran` dan `menit_keterlambatan`, serta mengirimkan flash message notifikasi dan Web Push spesifik (misal: *"Anda tercatat terlambat 61 menit dari jadwal KBM (09:00 WIB)"*).
    - **Penyelarasan Tampilan UI Siswa:**
      - Di halaman kamera `siswa/presensi_foto.blade.php`: Menampilkan card info jadwal KBM (jam sesi, target masuk, batas toleransi) dengan badge status real-time (`Tepat Waktu` / `Terlambat (+XX mnt)`), teks alert peringatan jika lewat toleransi, serta pembaruan kartu hasil presensi.
      - Di dashboard siswa `siswa/dashboard.blade.php`: Kartu kehadiran hari ini (`.todayCard`) otomatis menampilkan border/ikon warning dan chip keterlambatan `+XX Mnt`.
      - Di riwayat siswa `siswa/riwayat.blade.php`: Menampilkan badge `Terlambat (+XX mnt)` di samping status Hadir.
    - **Pengujian Otomatis:**
      - Feature test `test_siswa_presensi_evaluates_late_when_exceeding_tolerance_limit` di `tests/Feature/SiswaRoleAndPresensiTest.php`.
      - Seluruh test suite (135 tests, 572 assertions) lulus 100%.

#### 4.11 Modernisasi & Penyelarasan Style Halaman Absen Siswa (Design System & Responsivitas Mobile)
- 🟢 **Standardisasi Kartu Pasca-Presensi Mandiri, Time-Gating, & Modal Bukti Foto Siswa**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Akar Kebutuhan:** Tampilan halaman presensi siswa setelah melakukan absen masuk sebelumnya masih menggunakan komponen kaku/tabel sederhana yang kurang konsisten dengan layout modern halaman lain (`.data-mobile-card`, `.statusBanner`, `.dmc-grid`, dsb.) dan kurang optimal di layar perangkat mobile.
    - **Penyelarasan Kartu Bukti Presensi (`resources/views/siswa/presensi_foto.blade.php`):**
      - Menggunakan `.statusBanner.done` (tepat waktu) dan `.statusBanner.running` (terlambat) dengan ikon status selaras.
      - Membungkus detail bukti presensi mandiri ke dalam `.data-mobile-card` lengkap dengan header tanggal, badge kehadiran (`Hadir (Tepat Waktu)` / `Terlambat (+XX mnt)` / `Lebih Awal`), dan card profil snapshot selfie siswa.
      - Menampilkan grid informasi rapi (`.dmc-grid` & `.dmc-field`): Jam Kedatangan, Status Kehadiran, Titik Lokasi Belajar, Integritas GPS, serta detail Sesi KBM Terkait (mata pelajaran & tutor pengampu).
      - Menyelaraskan tombol aksi responsif (`.dmc-footer` & `.dmc-actions`) menuju Dashboard, Jadwal Mingguan, dan Riwayat Presensi.
    - **Penyelarasan Kartu Time-Gated (`no_schedule` & `too_early`):**
      - Merestrukturisasi tampilan saat jadwal belum tiba atau tidak ada KBM ke dalam `.statusBanner` dan `.data-mobile-card` yang rapi di layar ponsel dengan tipografi harmonis dan tombol aksi terstandarisasi.
    - **Modal Pratinjau Foto Bukti Presensi (`#buktiPhotoModal`):**
      - Menambahkan modal preview foto snapshot selfie presensi yang dapat diklik langsung dari foto avatar untuk memperbesar gambar secara jernih dan responsif.
    - **Standarisasi CSS Design System (`resources/css/app.css`):**
      - Menambahkan kelas tombol sekunder terstandarisasi `.profileBtnSecondary` yang adaptif baik pada Light Mode maupun Dark Mode (`[data-theme="dark"]`).
    - **Pengujian & QA:**
      - Seluruh suite pengujian automated feature tests (135 tests, 572 assertions) lulus 100%. Formatter Laravel Pint lolos tanpa error.

#### 4.12 Penyederhanaan Database Seeder Khusus Akun Pengguna (Account-Only Seeding)
- 🟢 **Standardisasi Seeder Default (`DatabaseSeeder`) Terisolasi Khusus Akun Pengguna**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Akar Kebutuhan:** Sebelumnya, eksekusi `php artisan db:seed` secara otomatis men-generate data master, jadwal operasional, dan puluhan sesi dummy kalender (`JadwalSeeder`, `JadwalRutinSeeder`, `KategoriTutorialSeeder`, dll.). Dibutuhkan alur seeding default yang bersih, ringan, dan hanya sebatas inisialisasi akun pengguna untuk seluruh role.
    - **Penyelarasan `DatabaseSeeder` (`database/seeders/DatabaseSeeder.php`):**
      - Membatasi panggilan seeder utama hanya pada 4 seeder akun:
        1. `AdminSeeder::class` (Akun Admin utama).
        2. `UserRoleSeeder::class` (Akun Admin operasional, Tutor pengajar, dan Kepala Sekolah).
        3. `MagangSeeder::class` (Akun Mahasiswa Magang/PKL).
        4. `SiswaUserSeeder::class` (Akun Siswa presensi mandiri).
      - Menghapus pemanggilan seeder jadwal, master tarif, dan generator sesi dari run default `DatabaseSeeder`, namun tetap mempertahankan file-file seeder tersebut secara independen di `database/seeders/` untuk kebutuhan manual testing bila diperlukan.
    - **Penyempurnaan `SiswaUserSeeder`:**
      - Menambahkan fallback mandiri (`self-contained`) untuk memastikan relasi kelas default dan data profil siswa otomatis terbentuk tanpa bergantung pada dummy seeder eksternal.
      - Menyelaraskan query kolom sesuai struktur migrasi aktif (`no_absen` tanpa kolom usang `nis` dan `alamat`).
    - **Verifikasi:**
      - Perintah `php artisan db:seed` sukses mengeksekusi pembuatan seluruh akun pengguna (Admin, Kepsek, Tutor, Magang, Siswa) dengan bersih dan cepat.
      - Seluruh test suite (135 tests, 572 assertions) tetap lulus 100%.

#### 4.13 Modernisasi Antarmuka Login Autentikasi (Responsive Mobile & Design System)
- 🟢 **Redesain Antarmuka Login Autentikasi Multi-Peran**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Akar Kebutuhan:** Tampilan login sebelumnya menggunakan layout ilustrasi lawas yang memakan ruang vertikal terlalu besar pada layar ponsel, tidak memiliki toggle password (show/hide), tidak mendukung preferensi Dark Mode, dan belum mengadopsi komponen design system modern PKBM Pikat.
    - **Arsitektur Responsive (Mobile-First & Desktop Split Card):**
      - **Mobile (< 768px):** Tampilan kartu fluid di tengah dengan header kompak memuat logo resmi sekolah (`Logo.jpeg`), judul sistem presensi, dan form yang ramah jempol (*thumb-friendly*) tanpa scrolling yang melelahkan.
      - **Desktop/Tablet (>= 768px):** Tampilan split card modern (lebar 920px); sisi kiri memuat panel showcase brand bergradien biru signature PKBM Pikat dengan sorotan fitur (Geofencing GPS, Kalender Sesi Real-time, Rekapitulasi Presensi & Payroll), dan sisi kanan memuat formulir kredensial akun.
    - **Fitur Interaktivitas & UX Formulir:**
      - **Toggle Show/Hide Password:** Ikon mata interaktif (`ion-icon name="eye-outline"` / `eye-off-outline`) untuk memudahkan pengecekan pengetikan kata sandi di ponsel.
      - **Input Icons:** Ikon pembantu visual (`person-outline` dan `lock-closed-outline`) dengan efek fokus bercahaya (`glow shadow`).
      - **Opsi Remember Me & Bantuan:** Checkbox modern "Ingat Saya" untuk menjaga sesi login tetap aktif, serta tautan bantuan WhatsApp Admin resmi.
      - **Integrasi Single Popup Toast (Anti-Redundan):** Notifikasi pesan error/warning/success dialihkan 100% ke sistem floating popup toast global (`.app-toast-container` via meta flash session) yang konsisten di seluruh aplikasi, sekaligus mengeliminasi banner alert inline redundan di dalam form login agar antarmuka tetap bersih dan tidak bertumpuk ganda.
      - **State Loading & Anti Double-Click:** Animasi teks "Memverifikasi..." dan penonaktifan tombol submit saat proses autentikasi berlangsung.
      - **Theme Switcher Instant:** Tombol toggle mode gelap/terang di sudut kanan atas yang otomatis tersimpan di `localStorage`.
    - **Penyelarasan CSS (`resources/css/app.css`):**
      - Menggunakan token CSS variabel `--font-sans` (Inter), `--blue`, `--blue2`, `--blue-gradient`, `--radius-xl`, serta ambient glow background blur yang menawan dan ringan.
    - **Verifikasi:**
      - Seluruh test suite (135 tests, 572 assertions) lulus 100%. Formatter Laravel Pint lolos rapi. Production bundle Vite terkompilasi bersih.

#### 4.14 Harmonisasi Logika Sesi Durasi Non-SK (4-Role Harmonization: Tutor, Siswa, Admin, Kepsek)
- 🟢 **Penyelarasan & Proteksi Menyeluruh Sesi KBM di Luar Durasi SK**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang Masalah:** SK Kepala PKBM Pikat mengatur durasi resmi tutorial 1.5 jam, 2 jam, dan 3 jam dengan nominal honor flat per pertemuan. Namun di lapangan, tutor kerap membuat jadwal dengan durasi khusus (misal 1 jam, 1.25 jam, atau 4 jam) yang tidak terdapat di master SK. Kondisi ini sebelumnya berpotensi menimbulkan cacat logika: jebakan lockout 1 jam absen pulang tutor pada sesi kilat, ketidaksesuaian toleransi keterlambatan siswa, ketiadaan visibilitas di admin, serta anomali pelaporan payroll kepsek.
    - **Peran Tutor (Fleksibilitas Terbimbing & Smart SK Binding):**
      - Modal Buat Jadwal Belajar (`tutor/jadwal_sesi/index.blade.php`) dilengkapi dropdown kategori SK di atas input waktu.
      - Memilih kategori SK otomatis menghitung dan mengisi `jam_pulang` sesuai durasi resmi.
      - Jika tutor mengubah jam pulang menjadi durasi non-SK (misal 1 jam 15 menit), sistem menampilkan *Live Warning Callout* (`#boxWarningNonSk`) yang menginformasikan bahwa durasi tidak ada di SK, sesi ditandai secara khusus, dan kompensasi menggunakan tarif flat default SK.
    - **Proteksi Clock-Out Adaptif Tutor (`PresensiFotoController`):**
      - Mengganti pembatasan statis 3600 detik (1 jam) dengan ambang batas adaptif: `min(3600, max(900, (int) round($durasiRencanaDetik * 0.7)))`.
      - Pada sesi berdurasi singkat ($\le 60$ menit), tutor dapat melakukan presensi pulang setelah memenuhi 70% durasi belajar (minimal 15 menit). Misalnya, sesi 30 menit dapat clock-out di menit ke-21 tanpa terblokir.
    - **Peran Siswa (Toleransi Keterlambatan Proporsional di `SiswaPresensiController`):**
      - Untuk sesi singkat ($< 90$ menit), batas toleransi keterlambatan presensi mandiri disesuaikan dinamis menjadi: `min(defaultTolerance, max(10, (int) round($durasiMenit * 0.3)))`.
      - Mencegah siswa pada sesi kilat 30 menit yang baru hadir di menit ke-25 keliru tercatat sebagai *"Tepat Waktu"*.
    - **Peran Admin (Transparansi Kurikulum & Audit Trail):**
      - Pada `JadwalSesiController`, jika sesi berdurasi di luar SK, controller otomatis menyematkan tag penanda transparan `[Jadwal Khusus: Durasi X Jam di luar SK]` pada kolom catatan sesi maupun keterangan master pola rutin.
      - Menjaga integritas data tanpa memutus fleksibilitas tutor.
    - **Peran Kepala Sekolah (Transparansi Finansial & Audit Payroll):**
      - Pada `PayrollService`, sesi berdurasi di luar SK diberi label transparan: `Tutorial Non-SK (Aktual X.Xj - Flat Default SK)` dengan snapshot honor default.
      - Pada view rincian payroll (`admin/payroll/show.blade.php`), sesi non-SK ditandai dengan badge oranye `Non-SK` pada tabel desktop dan kartu mobile sehingga Kepala Sekolah memiliki transparansi finansial penuh tanpa keraguan audit.
    - **Testing & Verifikasi:**
      - Feature test baru `test_tutor_can_create_custom_duration_session_with_non_sk_tagging` ditambahkan pada `tests/Feature/TutorJadwalMandiriTest.php`.
      - Seluruh test suite (142 tests, 607 assertions) lulus 100%. Kompilasi Vite asset dan linter Laravel Pint lolos rapi.

#### 4.15 Perbaikan Komprehensif Penyimpanan Jadwal Belajar Mandiri Tutor & Error Feedback
- 🟢 **Eliminasi Silent Failure, Sanitasi Input `kategori_tutorial_id = 'custom'`, Normalisasi Waktu & UI Error Alert**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Akar Masalah:**
      1. Ketika tutor memilih durasi belajar non-SK atau durasi khusus, JavaScript di form modal mengubah dropdown `kategori_tutorial_id` menjadi `'custom'`. Nilai string ini ditolak oleh validasi Laravel `'kategori_tutorial_id' => ['nullable', 'exists:kategori_tutorials,id']` karena bukan integer ID tabel `kategori_tutorials`.
      2. Tampilan `tutor/jadwal_sesi/index.blade.php` tidak memiliki penampil error `$errors->any()` maupun script pembuka modal saat terjadi kegagalan validasi, menyebabkan efek *silent failure* (modal tertutup dan halaman me-reload seolah tombol tidak bekerja).
      3. Format input jam `date_format:H:i` menolak format waktu peramban yang menyertakan detik (`H:i:s`).
      4. Bug konstan `JadwalRutin::HARI_LABELS` yang belum didefinisikan memicu exception saat pengiriman Web Push notifikasi jadwal ke siswa.
    - **Penyelesaian Backend (`JadwalSesiController` & `JadwalRutin`):**
      - **Pre-Validation Input Sanitization:** Menyaring nilai `kategori_tutorial_id` yang bernilai `'custom'`, `'0'`, atau `''` menjadi `null` sebelum validasi dipanggil, sehingga controller dapat mengeksekusi logika fallback durasi non-SK tanpa tersandung aturan `exists:kategori_tutorials,id`.
      - **Normalisasi Waktu:** Memotong string waktu `jam_masuk`, `jam_pulang`, `jam_masuk_rencana`, `jam_pulang_rencana` menjadi 5 karakter (`H:i`) jika dikirimkan dengan detik dari browser peramban.
      - **Definisi `HARI_LABELS` & Resolusi `$katNama`:** Menambahkan array konstanta `HARI_LABELS` pada model `JadwalRutin` dan memperbaiki resolusi nama kategori tutorial pada pesan Web Push siswa.
    - **Penyelesaian Frontend Blade & JavaScript (`tutor/jadwal_sesi/index.blade.php`):**
      - Menambahkan penampil error flash banner session dan daftar pesan kesalahan `$errors->all()` di halaman kalender utama dan di dalam bodi modal drawer `#modalJadwalBaru`.
      - Menambahkan script inisialisasi dan auto-reopen modal jika `@if ($errors->any())` dengan tetap mempertahankan nilai input sebelumnya (`old(...)`) dan mode yang dipilih (Rutin vs Sekali).
      - Menambahkan toggle atribut `disabled = true/false` pada elemen input mode yang tidak aktif via `setScheduleMode()` sehingga form tidak mengirimkan payload kosong/tumpang tindih.
    - **Testing & Verifikasi:**
#### 4.16 Unifikasi Modul Penjadwalan Admin & Eliminasi Redundansi Antarmuka (Unified Schedule Hub)
- 🟢 **Standardisasi 1-Pintu Jadwal Admin, Konsistensi Desain Tutor, & Pembersihan File Redundan**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Akar Masalah & Redundansi Sistem:** Sebelumnya, modul jadwal di panel Admin terpecah menjadi 3 halaman dan folder terpisah (`admin/jadwal` untuk agenda sekolah, `admin/jadwal_rutin` untuk pola rutin, dan `admin/jadwal_sesi_kbm` untuk sesi harian), lengkap dengan file `create.blade.php` dan `edit.blade.php` terpisah. Alur ini menciptakan inkonsistensi terhadap portal Tutor (yang sudah menggunakan 1 pintu terpadu), membingungkan alur kerja Admin, dan melipatgandakan beban pemeliharaan kode.
    - **Pemusatan ke Unified Schedule Hub (`/admin/jadwal-sesi-kbm`):**
      - Seluruh manajemen jadwal kini dikelola melalui 1 file Blade utama: `resources/views/admin/jadwal_sesi/index.blade.php`.
      - Menyediakan **3 Tab Terintegrasi**:
        1. *Jadwal Sesi KBM Harian* (`tab=sesi`): Kalender bulanan KBM seluruh tutor, pemantauan sesi, filter tutor & status, modal tambah sesi, modal reschedule, dan modal edit sesi.
        2. *Pola Rutin KBM* (`tab=rutin`): Master pola mingguan tutor-murid, filter tutor/murid/hari/status, generate manual 4 pekan, toggle pause/aktif, dan modal edit pola rutin.
        3. *Agenda Acara PKBM* (`tab=agenda`): Kalender kegiatan resmi, pengumuman, ujian, libur sekolah, modal tambah agenda, modal edit agenda, export Excel agenda, dan modal import agenda spreadsheet massal.
      - Seluruh interaksi tambah dan edit diselaraskan menggunakan **Modal In-Page** yang seragam, meniadakan perpindahan ke halaman form eksternal.
    - **Pembersihan 6 File Blade Lama yang Redundan:** Menghapus folder usang `resources/views/admin/jadwal/` (`index`, `create`, `edit`) dan `resources/views/admin/jadwal_rutin/` (`index`, `create`, `edit`) dari repositori project.
    - **Smart Delegation pada Controller Lama (`JadwalController` & `JadwalRutinController`):**
      - Method `index()` pada controller lama otomatis mendelegasikan query ke `JadwalSesiKbmController` dengan parameter tab terkait (`tab=agenda` dan `tab=rutin`) dengan status HTTP 200.
      - Method `create()` dan `edit()` dialihkan langsung via redirect ke tab bersangkutan pada Unified Hub dengan auto-open trigger modal via parameter URL (`tambah=1`, `edit_agenda={id}`, `edit_rutin={id}`).
      - Fitur spreadsheet (`exportExcel`, `importExcel`, `downloadTemplate`) tetap 100% aktif dan terintegrasi.
    - **Testing & QA Verification:**
      - Seluruh feature test terkait jadwal (`AdminJadwalSesiKbmTest`, `JadwalRutinAndPresensiGatingTest`, `SpreadsheetImportExportTest`, `JadwalLokasiTrackingTest`, `JadwalSesiPenggantiTest`, `TutorJadwalMandiriTest`) lulus 100% tanpa regresi.

---

### 5. Master Data Relasional & Siklus Siswa (Academic Lifecycle)

#### 5.1 Relasi Murni Master Jenjang & Kelas Rombel
- 🟢 **Tabel `jenjang_pakets` & Foreign Key `kelas.jenjang_paket_id`**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Tabel dinamis `jenjang_pakets` (Paket A, B, C, Vokasi, Kursus, dsb.) dan relasi Foreign Key murni `kelas.jenjang_paket_id` $\rightarrow$ `jenjang_pakets.id`.

#### 5.2 Siklus Hidup Siswa (Lifecycle Status) & Anti Data-Loss
- 🟢 **Siklus Hidup Siswa & SoftDeletes**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Status `aktif`, `alumni`, `cuti`, `nonaktif`, `SoftDeletes` (`deleted_at`), dan proteksi hapus jenjang paket aktif dengan fitur migrasi rombel.

#### 5.3 Deteksi Otomatis Multi-Rombel (Sesi Gabungan Komunitas)
- 🟢 **Deteksi Otomatis Sesi Gabungan Komunitas**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Backend otomatis mendeteksi jika murid berasal dari $>1$ kelas berbeda dalam jenjang paket yang sama $\rightarrow$ otomatis menerapkan skema Gabungan Komunitas (Rp 50.000,- / rombel).

---

### 6. Integrasi Interoperabilitas Sistem & Notifikasi (Integrations)

#### 6.1 Web Push Notification Real-Time & Unified Scheduler Engine (Multi-Role)
- 🟢 **Infrastruktur Web Push, VAPID & Guzzle Client**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Paket `minishlink/web-push`, command `webpush:vapid`, migrasi `push_subscriptions`, dan `WebPushService` dengan proteksi SSL bypass Windows/Laragon serta helper pengiriman multi-role (`sendToUser`, `sendToSiswa`, `sendToTutor`, `sendToMagang`, `sendToAdmins`, `sendToKepsek`).
- 🟢 **Auto-Sync Token Browser & Client Push Manager**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Script `resources/js/push-notification.js` auto-sinkronisasi token browser, auto-reconnect, dan pengujian push mandiri di menu Profil seluruh role (Tutor, Siswa, Magang, Admin, Kepsek).
- 🟢 **Otomatisasi Trigger Push Notifikasi Sistem Real-Time & Scheduled Cron Multi-Trigger**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Notifikasi instan presensi masuk/pulang Tutor, Siswa, dan Magang.
    - Notifikasi otomatis ke Siswa saat Tutor menjadwalkan atau mereschedule sesi belajar KBM.
    - Alert instan ke Tutor saat Siswa bimbingan telah tiba dan melakukan check-in di sekolah.
    - Notifikasi pengajuan izin & lupa lapor ke Kepala Sekolah beserta persetujuannya.
    - **Ekspansi Tipe Notifikasi & Pengingat Terpadu (`SendAbsenReminderCommand` & `WebPushService`)**:
      1. **Notifikasi Presensi Mendatang (`--type=upcoming`)**: Pengingat prediktif 15-30 menit sebelum jam sesi KBM dimulai untuk Tutor & Murid, serta pengingat shift kerja magang pukul 07:45 WIB.
      2. **Peringatan Waktu Presensi Terlambat (`--type=late-warning`)**: Peringatan otomatis bagi Tutor/Murid yang belum absen masuk saat sesi KBM telah berjalan $\ge 10$ menit, serta peringatan bagi Mahasiswa Magang yang belum absen setelah pukul 08:15 WIB.
      3. **Peringatan Checkout Terlewat (`--type=clockout-overdue`)**: Peringatan saat jam selesai rencana KBM telah berakhir namun Tutor belum mengunggah foto presensi pulang, serta peringatan checkout bagi Magang setelah pukul 16:30 WIB.
      4. **Rekapitulasi Keterlambatan Harian (`--type=late-summary`)**: Ringkasan harian jumlah presensi terlambat (tutor & murid) yang dikirimkan otomatis kepada Kepala Sekolah dan Administrator pada pukul 11:30 dan 16:30 WIB.
      5. **Mekanisme Anti-Spam / Deduplication Throttling**: Menggunakan cache atomic (`Cache::put($key, true, now()->addHours(4))`) per sesi, per tanggal, dan per blok jam agar pengguna tidak menerima notifikasi berulang untuk sesi yang sama.
    - Otomatisasi cron scheduler terpadu di `routes/console.php` (menjalankan trigger `upcoming`, `late-warning`, `clockout-overdue`, dan `late-summary` secara berkala).
    - Broadcast pengumuman slip gaji / honorarium kepada tutor.
    - **Automated QA Verification**: 9 feature tests komprehensif di `tests/Feature/MultiRoleNotificationAndReminderTest.php` lulus 100% (26 assertions).

#### 6.2 Import & Export Massal Data (Bulk Data Management)
- 🟢 **Import & Export Spreadsheet Excel/CSV**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Ekspor laporan presensi komprehensif 14 kolom + KPI cards (`PresensiExport.php`), ekspor/import massal data Siswa, Tutor/Karyawan, Jadwal/Agenda, dan Presensi Retroaktif via `maatwebsite/excel`.

#### 6.3 Integrasi Eksternal (Jangka Panjang) & Harmonisasi Akun SIMPIKAT
- 🟢 **Integrasi Akun Terpusat (SSO SIM PKBM Pikat One-Time Signed Token & Shared Session)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Autentikasi dua arah antara portal utama SIMPIKAT (`pkbmpikat.com`) dan Presensi PKBM Pikat (`kehadiran.pkbmpikat.com`) berbasis *HMAC-SHA256 One-Time Signed Token*.
    - Endpoint Inbound `GET /sso/simpikat` yang memvalidasi integritas token kriptografis, masa berlaku (TTL), dan target aplikasi (`presensi`), dilanjutkan dengan *Just-In-Time (JIT) Provisioning* dan auto-login instan tanpa input kata sandi.
    - Endpoint Outbound `GET /sso/ke-simpikat` bagi pengguna aktif di Presensi untuk berpindah kembali ke portal SIMPIKAT tanpa login ulang.
    - Opsi *Cross-Subdomain Shared Session* (`SESSION_DOMAIN=.pkbmpikat.com`).
    - Panduan integrasi kode PHP siap pakai untuk SIMPIKAT pada `docs/panduan_integrasi_sso_simpikat.md`.
    - Dilengkapi 7 automated tests pada `tests/Feature/SimpikatSsoAuthTest.php` yang lulus 100%.
- 🟢 **Harmonisasi Multi-Identitas & Proteksi Anti-Duplikasi Akun SIMPIKAT**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Database Migration:** Penambahan kolom `simpikat_id` (bigint, indexed) dan `username` (varchar 100, unique) pada tabel `users`, serta pemisahan kolom `nik` (varchar 30, kependudukan 16 digit KTP/KK) dan `nis` pada tabel `murid`.
    - **Immutable Anchor System:** `SimpikatAuthService` mengunci relasi akun berbasis `simpikat_id`. Akun presensi 100% kebal duplikasi meskipun nama pengguna, email, atau NIK siswa diubah oleh operator SIMPIKAT.
    - **Multi-Identity Resolver (`AuthWebController`):** Pengguna dapat login secara fleksibel menggunakan Username (`miaangelina`), NIK KTP (`327301...`), NIS, NISN, atau Email tanpa kendala.
    - **Pengujian:** Automated test suite `SimpikatIntegrationAuthTest` (7 tests, 45 assertions) dan `QuickLoginTest` (8 tests, 84 assertions) lulus 100%.
- ⚪ **Notifikasi WhatsApp Gateway**: [PENDING]

---

### 7. Executive Dashboard & Business Intelligence (Analytics)

#### 7.1 Dashboard Analytics Kepala Sekolah
- 🟢 **Heatmap Kehadiran, Tren Kinerja & Leaderboard KPI Tutor**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Grafik interaktif Chart.js tren kehadiran 6 bulan terakhir (`AnalyticsService.php`), kalkulasi skor composite KPI Tutor, dan leaderboard peringkat kedisiplinan (#1 Gold, #2 Silver, #3 Bronze).

#### 7.2 Laporan Standar Akreditasi Pendidikan
- ⚪ **Format Laporan Otomatis Akreditasi Pendidikan Kesetaraan (BAN PDM / PNF)**: [PENDING]

---

### 8. Standardisasi UI/UX, Layout Responsif & Feedback Terpadu

#### 8.1 Standardisasi Navigasi & Spacing Dashboard Antar Role
- 🟢 **Sticky Top Navigation & Breathing Room Layout**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:** Topbar navigasi sticky, header section `.sectionTitleRow`, dan grid 2-kolom desktop ($\ge 992$px) seimbang.

#### 8.4 UI/UX Polish, Kontras Tombol, Dialog Modal & Navigasi Ikon
- 🟢 **Penyelarasan Kontras Tombol, Dialog Modal & Navigasi Admin**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Perbaikan kontras warna teks tombol `.btnNavMaps` (Petunjuk Arah/Peta), `.btnLiveGpsActive`, dan tombol aksi peta di seluruh view presensi agar teks dan ikon terbaca kontras dan jelas (tidak hanya saat hover).
    - Penambahan wrapper background `.navIconWrap` pada item menu Master Jadwal & Shift Kerja di `navigasi_bawah_admin.blade.php` agar selaras dan konsisten dengan seluruh item navigasi lainnya.
    - Standardisasi styling dialog konfirmasi `.app-modal-card`, `.app-modal-header`, `.app-modal-footer` pada `resources/css/app.css` dengan dukungan Dark Mode, scrolling viewport adaptif (`max-height: calc(100dvh - 32px)`), dan tata letak responsif pada perangkat mobile.
    - **Standardisasi & Kelengkapan Varian Warna KPI Card (`.kpi-card`)**:
      - Mengatasi celah style di `resources/css/app.css` di mana kartu KPI dengan kelas warna `.cyan` dan `.purple` (digunakan pada `admin/jadwal_kerja/index.blade.php` dan `admin/jadwal_rutin/index.blade.php`) belum terdefinisi.
      - Melengkapi spektrum varian warna penuh yang selaras dengan sistem token aplikasi (`.navCardIcon`): `.emerald`, `.blue`, `.cyan`, `.indigo`, `.purple`, `.amber`, `.orange`, `.rose`, `.teal`, `.slate`.
      - Menerapkan gradient aksen `::before`, latar ikon `.kpi-icon-wrap`, dan warna angka metrik `.kpi-val` untuk masing-masing varian.
      - Menambahkan optimasi kontras WCAG untuk tema gelap (`[data-theme="dark"] .kpi-card.<color>`), sehingga teks metrik dan ikon tetap tajam, cerah, dan ramah pembaca di latar belakang gelap.
    - **Resolusi Kelengkapan Style Komponen Tabel, Empty State & Utility (`app.css`)**:
      - Menyelesaikan ketiadaan styling pada state kosong tabel: `.tableEmptyState`, `.table-empty-state`, `.tableEmptyIcon`, `.table-empty-icon`, `.tableEmptyTitle`, `.table-empty-title`, `.tableEmptyDesc`, dan `.table-empty-desc` baik untuk mode desktop maupun kartu mobile, lengkap dengan dukungan mode gelap (*Dark Mode*).
      - Menyelaraskan selector `.filterActionsGroup` dan `.filterActionGroup` pada form filter master data.
      - Melengkapi komponen baris tabel data pengguna: `.table-user-cell`, `.table-user-avatar`, `.table-user-avatar-placeholder`, `.table-user-info`, `.table-user-name`, `.table-user-email`, `.table-phone-link`, `.table-actions-group`, dan `.table-compact`.
      - Melengkapi komponen kartu mobile profil pengguna: `.dmc-user-info`, `.dmc-avatar`, `.dmc-avatar-placeholder`, dan `.dmc-badges`.
      - Melengkapi utility interaktif: `@keyframes spin` & `.spinIcon`, `.radarInfo` (radar proximity Leaflet), serta `.activeBody` (kartu sesi magang aktif).
    - **Modernisasi & Desain Responsif Modal Import Excel (`app.css` & Admin Views)**:
      - Menstandarisasi antarmuka modal impor spreadsheet Excel di 4 modul Admin: Siswa (`admin/siswa/index.blade.php`), Kelola Akun/Karyawan (`admin/karyawan/index.blade.php`), Jadwal & Agenda PKBM (`admin/jadwal/index.blade.php`), dan Rekap Laporan Presensi (`admin/laporan/index.blade.php`).
      - Komponen banner edukasi unduh format template (`.import-template-banner`, `.import-template-info`, `.import-template-icon`, `.import-template-texts`, `.btn-download-template`) dengan gaya tombol modern dan responsif.
      - Komponen kartu visual file terpilih (`.file-selected-card`, `.fsc-info`, `.fsc-icon`, `.fsc-details`, `.fsc-name`, `.fsc-meta`, `.fsc-remove-btn`) yang menampilkan ekstensi berkas, ukuran riil dalam KB/MB, status badge "Siap diunggah", serta tombol hapus/reset pilihan file.
      - Script client-side terstandarisasi (`handleExcelFileSelected` & `clearSelectedExcel`) dengan validasi otomatis: ukuran maksimal file (5 MB) dan format berkas (`.xlsx`, `.xls`, `.csv`).
      - Penyelarasan tombol aksi modal (`.btnOutline` dan `.profileBtnPrimary`), backdrop click-to-close (`onclick="if(event.target===this) this.style.display='none'"`), serta perataan tombol bertumpuk (*stacked*) pada layar kecil ($\le 540$px dan $\le 480$px) tanpa menghasilkan overflow horizontal.
      - Dukungan penuh *Dark Mode* (`[data-theme="dark"]`) dengan kontras border, warna teks, dan latar belakang yang harmonis.



---

### 9. Portal & Presensi Mandiri Siswa PKBM (*Student Self-Attendance*)

#### 9.1 Autentikasi & Arsitektur Role Siswa
- 🟢 **Role Siswa, Middleware & Relasi User**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Integrasi role `'siswa'` pada `RoleMiddleware`, pengalihan otomatis login di `AuthWebController`, dan pembatasan akses rute `/siswa/*`.
    - Migrasi penambahan kolom `user_id` pada tabel `siswas`, relasi timbal-balik `belongsTo(User::class)` & `hasOne(Siswa::class)`, serta pembuatan `SiswaUserSeeder`.
    - **Sinkronisasi Otomatis Model (`App\Observers\SiswaObserver`)**:
      - **Auto-Provisioning**: Setiap kali Siswa baru dibuat (via Form Admin, Excel Import, atau Seeder), akun `User` dengan role `siswa` otomatis dibuat dan dikaitkan ke `user_id`.
      - **Auto-Update**: Saat nama atau kontak siswa diperbarui, data di tabel `users` otomatis tersinkronisasi.
      - **Auto-Deactivate**: Saat siswa diarsipkan (soft delete) atau status diset nonaktif/alumni, akun `User` otomatis dinonaktifkan (`is_active = 0`).
      - **Admin Reset Password**: Tombol reset password default (`password123`) pada halaman detail Siswa di panel Admin (`admin.siswa.resetPassword`).
    - **Normalisasi Identifier & Fleksibilitas Login Siswa (`AuthWebController`)**:
      - Mendukung berbagai variasi input username: `sw001`, `SW001`, `SW0001`, `001`, `01`, `1`, `siswa@pkbmpikat.com`, `siswa001@pkbmpikat.com`, maupun NIK `SW202601`.
    - **Desain Notifikasi Alert Login (`login.blade.php` & `app.css`)**:
      - Komponen visual alert `.login-alert` dengan warna kontras, border lembut, icon, dan animasi `fadeInSlide` agar pesan peringatan atau kesalahan selalu terlihat jelas oleh pengguna.
    - **Fitur Quick Login Pengujian Multi-Role (Testing & Dev Mode)**:
      - **Panel Pengujian di Halaman Login (`auth.login`)**: Penambahan kartu demo untuk 5 role (`admin`, `kepala_sekolah`, `tutor`, `magang`, `siswa`) dengan skema warna khas (Indigo, Amber, Emerald, Cyan, Purple).
      - **Dua Opsi Interaksi Cepat**:
        1. **Masuk Langsung (1-Klik)**: Tombol `⚡ Masuk` yang langsung mengirimkan request ke `route('login.quick')`, melakukan autentikasi otomatis, meregenerasi sesi, dan mengalihkan langsung ke dashboard role tujuan.
        2. **Isi Form Otomatis (`fillLoginForm`)**: Tombol `Isi` yang menyalin username dan password ke field form dengan efek visual *pulse highlight* (`.input-highlight-pulse`) serta auto-scroll pada perangkat mobile.
      - **Akses Rute GET Cepat (`/quick-login/{role}`)**: Memungkinkan tester dan developer berpindah role secara instan langsung melalui URL bar browser tanpa klik.
      - **Quick Role Switcher di Topbar (`navigasi_atas.blade.php`)**: Menu dropdown ringkas berikon ⚡ pada navigasi atas saat pengguna sudah login di mode dev/testing, memungkinkan perpindahan akun antar peran dalam 1-klik tanpa perlu logout terlebih dahulu.
      - **Resiliensi & Auto-Provisioning**: Helper `resolveQuickLoginUser` dan `createFallbackQuickLoginUser` memastikan akun fallback dan data relasional (Tutor, Siswa, Kelas, Magang, Kepsek, Admin) otomatis dibuat jika database belum di-seed, sehingga pengujian tidak pernah terhambat.
      - **Proteksi Lingkungan**: Rute dibatasi hanya untuk lingkungan `local`, `testing`, atau saat `APP_DEBUG=true`.
      - **Automated Test Suite (`QuickLoginTest.php`)**: 6 pengujian komprehensif (78 assertions) mencakup pengujian POST, GET, peralihan role dinamis saat login, fallback auto-provisioning, validasi role, dan rendering panel login.

#### 9.2 Presensi Mandiri Harian Siswa (Single Check-In / Kedatangan)
- 🟢 **Tabel `presensi_mandiri_siswas` & Engine Absensi Siswa**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Migrasi `create_presensi_mandiri_siswas_table` dan Model `PresensiMandiriSiswa.php`.
    - `SiswaPresensiController.php`: Form absensi masuk tunggal per hari dengan peta interaktif Leaflet, radar proximity, verifikasi radius geofence di lokasi PKBM/mitra, kamera selfie (mirror, switch facing, flash torch), anti fake-GPS, proteksi anti-duplikasi, auto-link ke status kehadiran di `jadwal_sesis`, serta eliminasi form pulang & jeda countdown 15 menit.
    - `SiswaDashboardController.php`: Dashboard ringkasan kehadiran mandiri dan sesi kelas dengan 2 status bersih (Belum Absen / Sudah Hadir), integrasi langsung kartu jadwal sesi KBM tutorial hari ini bersama tutor, agenda & jadwal kegiatan umum PKBM mendatang, filter riwayat kehadiran bulanan, modal preview foto presensi, serta pengaturan profil dan Web Push Notification.
    - Template antarmuka blade responsif: `siswa/dashboard.blade.php`, `siswa/presensi_foto.blade.php`, `siswa/riwayat.blade.php`, `siswa/profil.blade.php`, dan `navigasi_bawah_siswa.blade.php`.

#### 9.3 Pusat Pengelolaan Akun Pengguna Terintegrasi (Unified User & Account Center)
- 🟢 **Halaman Manajemen Akun Terpadu (`resources/views/admin/karyawan/index.blade.php`)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - Mengintegrasikan seluruh akun pengguna (Admin, Kepala Sekolah, Tutor/Pendidik, Siswa, dan Mahasiswa Magang) ke dalam satu pusat pengelolaan yang terstruktur.
    - **4 Kartu Metrik Cepat**: Total Pengguna, Tutor & Pengajar, Siswa Terdaftar, dan Magang/Staf Manajemen.
    - **Filter Peran Dropdown Responsif**: Dropdown pemilihan peran/role adaptif dengan live counter badge (`Semua Peran`, `Pendidik / Tutor`, `Peserta Didik / Siswa`, `Mahasiswa Magang`, `Administrator`, `Kepala Sekolah`) yang terintegrasi langsung dalam grid filter responsif.
    - **Fitur Aksi Lengkap**: Reset Password instan (`password123`) dengan dialog konfirmasi, toggle aktif/nonaktif, edit profil akun, dan link cerdas ke detail data modul terkait (Data Siswa, Slip Honor Tutor, Presensi Magang).
    - **Desain Responsif Desktop & Mobile**: Tabel modern pada desktop dan kartu ramah sentuhan (*touch-friendly $\ge 44\text{px}$*) pada layar smartphone.

#### 9.4 Sistem Pagination Responsif & Bahasa Indonesia
- 🟢 **Sentralisasi Komponen Navigasi Halaman (`resources/views/vendor/pagination/`)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - `custom.blade.php`, `bootstrap-5.blade.php`, `bootstrap-4.blade.php`, `default.blade.php`: Seluruh pagination di sistem diseragamkan dengan teks **Bahasa Indonesia** (`Sebelumnya`, `Selanjutnya`, `X / Y`, `Menampilkan X - Y dari Z data`).
    - Didaftarkan secara global di [AppServiceProvider.php](file:///c:/laragon/www/pengembangan-presensi-pikat/app/Providers/AppServiceProvider.php) via `Paginator::defaultView('vendor.pagination.custom')` & `Paginator::defaultSimpleView('vendor.pagination.custom')`.
    - **Dual-Mode Ultra-Responsive UI**: Mode desktop ($\gt 768\text{px}$) dengan pil nomor halaman (*page pills*) elegan + shadow aktif, dan mode mobile / tablet ($\le 768\text{px}$) beralih otomatis ke mode *compact touch navigation* berukuran sentuh nyaman ($\ge 42\text{px}$) dengan *zero horizontal overflow* pada seluruh smartphone.

#### 9.5 Pembatasan Kamera Presensi Selfie (Khusus Kamera Depan & Eliminasi Tombol Flip)
- 🟢 **Enforcement Kamera Depan & Eliminasi Manipulasi Kamera Belakang**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang:** Untuk menjamin autentisitas presensi wajah (selfie kehadiran), fitur flip kamera yang memungkinkan peralihan ke kamera belakang dibatasi. Pengambilan foto presensi diwajibkan 100% menggunakan kamera depan perangkat.
    - **Penyelarasan Antarmuka Multi-Role:**
      - Menghilangkan tombol flip/tukar kamera (`#btnToggleSwitch` / `switchCameraFacing()`) dari toolbar kamera melayang (`#camControlBar`) pada 4 modul presensi foto: Tutor (`resources/views/tutor/presensi_foto.blade.php`), Karyawan/Admin (`resources/views/karyawan/presensi_foto.blade.php`), Mahasiswa Magang (`resources/views/magang/presensi_foto.blade.php`), dan Siswa (`resources/views/siswa/presensi_foto.blade.php`).
      - Mengunci variabel client-side `currentFacingMode = 'user'` (dan `currentFacing = 'user'` pada siswa) sebagai konstanta.
      - Memperbarui fungsi `tryCamera()` / `openLiveCamera()` agar meminta video stream dengan constraint spesifik `{ facingMode: { ideal: 'user' } }` dengan fallback aman `{ facingMode: 'user' }` dan `{ video: true }`.
      - Mempertahankan orientasi cermin selfie (`isMirrored = true`) agar pratinjau kamera tampak alami seperti cermin.
      - Mengamankan fungsi `switchCameraFacing()` sebagai proteksi fallback yang menampilkan notifikasi informatif bahwa presensi kehadiran dibatasi hanya untuk kamera depan.

#### 9.6 Penyelarasan Frame Preview & True-Crop Foto Presensi (Portrait 3:4 WYSIWYG)
- 🟢 **Standarisasi Rasio 3:4 & Eliminasi Mismatch Preview vs Upload**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang:** Sebelumnya wadah kamera `.photoFrame` menggunakan rasio horizontal `4/3` dengan `object-fit: cover`, sementara canvas mengekstrak resolusi mentah sensor kamera (seringkali 9:16 portrait di smartphone) tanpa pemotongan. Akibatnya, pengguna mengalami *cropping* semu di preview tetapi gambar yang terkirim mencakup area yang tidak terlihat saat membidik.
    - **Penyesuaian UI & Layout:**
      - Memperbarui kelas `.photoFrame` di `resources/css/app.css` dengan `aspect-ratio: 3/4`, `max-width: 380px`, `max-height: 480px`, dan perataan tengah `margin-left: auto; margin-right: auto` agar ergonomis di layar ponsel dan rapi di desktop.
    - **Kalkulasi True-Crop pada Canvas (`snapPhoto`):**
      - Menerapkan algoritma crop simetris pada 4 modul presensi (`karyawan/presensi_foto.blade.php`, `tutor/presensi_foto.blade.php`, `magang/presensi_foto.blade.php`, `siswa/presensi_foto.blade.php`).
      - Jika rasio video lebih lebar dari 3:4 (misal 16:9 atau 4:3), dilakukan crop horizontal pada kedua sisi secara seimbang.
      - Jika rasio video lebih tinggi dari 3:4 (misal 9:16 portrait pada HP), dilakukan crop vertikal atas-bawah secara seimbang.
      - Menghasilkan kanvas beresolusi standar 3:4 (lebar maksimal 960px) dengan orientasi cermin (*mirroring*) yang sinkron.
      - File foto yang dikirim ke backend dan pratinjau `#previewImg` pas 100% dengan bingkai preview (WYSIWYG).

#### 9.7 Fitur Preloader Premium Terpadu (Konsisten & Responsif Mobile)
- 🟢 **Implementasi Komponen Preloader Multi-Layout**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang:** Menyelaraskan pengalaman navigasi antar halaman dengan indikator pemuatan (*preloader*) yang konsisten, bersih, dan responsif di seluruh tipe perangkat, mengadopsi standar arsitektur dari proyek `suksesmetalabadi`.
    - **Komponen Blade Terpadu (`resources/views/layouts/components/preloader.blade.php`):**
      - Menampilkan logo resmi PKBM Pikat (`assets/img/Logo.jpeg`) dengan animasi halus *pulse*, judul sistem, dan bilah animasi ramping (*thin progress bar indicator*).
      - Di-include secara global ke 4 layout & halaman utama: `layouts.admin`, `layouts.kepsek`, `layouts.presensi` (Tutor, Siswa, Magang, Karyawan), dan `auth.login`.
    - **Styling CSS & Dukungan Tema (`resources/css/app.css`):**
      - Desain terpadu dengan z-index `999999`, transisi fade-out `0.3s cubic-bezier(0.4, 0, 0.2, 1)`, dan adaptasi otomatis tema gelap (`[data-theme="dark"]`) berlatar `#0b132b` tanpa efek kedip putih (*zero flash*).
      - Responsif di perangkat mobile dengan penyesuaian skala pada layar berukuran $\le 380\text{px}$.
    - **Keandalan & Performa:**
      - Menghilangkan preloader secara instan saat event `load` selesai, dilengkapi fallback batas waktu 2 detik dan pendeteksi *bfcache* (`pageshow`) agar tidak menghambat pengguna.

#### 9.8 Penyelarasan Tombol Izin & Bantuan Presensi (Integrasi Modul Digital & Izin Perangkat)
- 🟢 **Integrasi Tombol Izin Resmi & Bantuan Kendala**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang:** Sebelumnya tombol izin pada halaman presensi hanya berupa tautan teks WhatsApp tunggal (`Izin / Kendala (Hubungi Admin)`). Hal ini membingungkan karena sistem telah memiliki alur digital formal untuk Pengajuan Izin/Sakit (`route('tutor.pengajuan-izin')`) dengan approval Kepala Sekolah (`route('kepsek.pengajuan-izin')`).
    - **Pemisahan Aksi Formal & Bantuan Teknis:**
      - Modul Tutor (`resources/views/tutor/presensi_foto.blade.php`): Menambahkan tombol utama `.btn-izin-action` menuju modul resmi `tutor.pengajuan-izin`, didampingi tombol sekunder bantuan kendala teknis WhatsApp.
      - Modul Karyawan/Admin/Kepsek (`resources/views/karyawan/presensi_foto.blade.php`): Menyelaraskan tombol aksi menuju persetujuan izin (`kepsek.pengajuan-izin`) bagi Kepala Sekolah atau rekap izin (`admin.izin.index`) bagi Admin, serta opsi bantuan WA.
      - Modul Magang & Siswa (`magang/presensi_foto.blade.php` & `siswa/presensi_foto.blade.php`): Melengkapi form presensi dengan tombol bantuan izin/kendala langsung ke pembina/admin via WhatsApp dengan template pesan otomatis yang terstruktur.
    - **Standardisasi Tombol Izin Perangkat (`#permWarning`):**
      - Memperbarui tombol pada banner peringatan kamera/GPS di 4 modul presensi menjadi tombol aksi jelas `<ion-icon name="refresh-outline"></ion-icon> Aktifkan Izin` dengan styling `.permWarnBtn` yang kontras dan ramah sentuhan mobile.

#### 9.9 Penyempurnaan Spacing, Kerapihan Style & Responsivitas Mobile Seluruh Halaman Presensi Foto

#### 9.10 Standardisasi Searchable Select Dropdown & Isolasi Tampilan Desktop vs Mobile
- 🟢 **Pemisahan Tampilan Dropdown Melayang (Desktop) dan Bottom Sheet Modal (Mobile)**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang:** Sebelumnya komponen *Searchable Select* membuat elemen portal *Mobile Bottom Sheet* (`.ss-mobile-sheet` dan `.ss-mobile-sheet-backdrop`) di akhir `document.body`. Karena aturan CSS-nya hanya didefinisikan di dalam `@media (max-width: 640px)`, pada tampilan layar desktop (> 640px) elemen tersebut tampil sebagai blok statis di bagian bawah halaman.
    - **Perbaikan CSS (`resources/css/searchable-select.css`):**
      - Menambahkan aturan dasar `.ss-mobile-sheet-backdrop, .ss-mobile-sheet { display: none !important; }` secara *default* di luar media query sehingga 100% tersembunyi pada mode desktop.
      - Pada media query mobile (`@media (max-width: 640px)`), mengaktifkan `.ss-mobile-sheet` secara `display: flex !important` dan menyembunyikan panel floating desktop `.ss-dropdown { display: none !important; }`.
    - **Hasil:** Tampilan desktop kini bersih tanpa ada elemen mengambang di bawah halaman, dan mode mobile tetap mendapatkan pengalaman bottom-sheet modal yang ergonomis.
- 🟢 **Refinement Layout, Card Padding, Typography, Student Picker & Touch Target Presensi**
  - **Status:** **SELESAI**
  - **Rincian Implementasi:**
    - **Latar Belakang:** Sebelumnya, halaman presensi foto (`tutor`, `karyawan`, `magang`, `siswa`) terlihat terlalu padat dan menempel rapat ke batas tepi layar maupun garis batas kartu. Hal ini disebabkan oleh styling global `.card { padding: 0; }` pada `resources/css/app.css` yang membuat form kontrol, peta leaflet, dan kamera membentur 1px border kartu secara langsung. Selain itu, kontainer `.pagePad` memiliki padding sempit 14px tanpa pembatas lebar (`max-width`), daftar siswa bimbingan tutor (`.siswa-item-row`) tidak memiliki aturan styling sehingga teks berhimpitan, dan tinggi daftar terhambat di 180px.
    - **Penyelarasan Style CSS (`resources/css/app.css`):**
      - **Isolasi Padding Kartu Presensi (`.pagePad .card`):** Diberikan padding lega 22px 20px (mobile: 18px 15px), margin bawah konsisten 22px (mobile: 18px), border-radius 20px, dan subtle elevation shadow (`box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03)`).
      - **Responsive Mobile-App Framing (`.pagePad`):** Ditambahkan `max-width: 580px; margin: 0 auto;` dengan padding adaptif (`18px 16px 120px` di mobile dan `26px 20px 120px` di desktop/tablet) agar tampilan terpusat menyerupai aplikasi smartphone yang kokoh dan rapi.
      - **Tipografi & Aksen Header Kartu (`.cardTitle`):** Diberikan font-size 15.5px, font-weight 800, padding bawah 12px, border pemisah bawah tipis (`border-bottom: 1px solid var(--border)`), serta mengaktifkan ikon Ionicons dengan warna biru primer (dan aksen terang di dark mode).
      - **Penyelarasan Pemilih Siswa Tutor (`.siswa-item-row` & `#listSiswaItems`):** Item siswa ditata menjadi baris kartu berjarak rapi dengan padding 12px 14px, radius 14px, border 1.5px, hover lift, serta highlight border biru saat dipilih. Batas scroll `#listSiswaItems` diperbesar ke 280px dengan scrollbar tipis kustom 5px.
      - **Standardisasi Touch Target & Tombol Submit (`.captureBtn`):** Tinggi minimum diseragamkan menjadi 52px dengan radius 16px, font tebal 800, ikon representatif (`checkmark-circle-outline` / `log-out-outline`), serta animasi micro-interaction hover lift.
      - **Penyelarasan Map Box & Frame Kamera:** Tinggi wadah peta disesuaikan menjadi 240px (desktop 280px), frame kamera selfie dibatasi `max-width: 360px` dengan border radius 20px dan soft shadow.
    - **Penyelarasan Antarmuka Blade Multi-Role:**
      - Modul Tutor (`resources/views/tutor/presensi_foto.blade.php`): Penambahan ikon pada setiap judul kartu (`time-outline`, `options-outline`, `location-outline`, `camera-outline`), input pencarian siswa dengan touch target 12px padding, serta ikon pada tombol checkout dan submit masuk.
      - Modul Karyawan/Admin/Kepsek (`resources/views/karyawan/presensi_foto.blade.php`): Penambahan ikon pada judul kartu Lokasi & Kamera, penambahan class `mb-4` pada kartu kamera, dan ikon pada tombol submit masuk & selesai.
      - Modul Magang (`resources/views/magang/presensi_foto.blade.php`): Penambahan ikon pada judul kartu Lokasi & Kamera (pada mode masuk maupun selesai), penambahan `mb-4`, dan ikon pada tombol aksi kirim presensi.
      - Modul Siswa (`resources/views/siswa/presensi_foto.blade.php`): Penambahan ikon pada judul kartu Lokasi & Kamera, penataan margin `mb-4` pada kartu foto, dan ikon pada tombol Kirim Presensi Masuk.
    - **Verifikasi & QA:**
      - Kompilasi build aset frontend (`npm run build`) sukses tanpa error.
      - Linter kode PHP (`vendor/bin/pint --format agent`) lolos 100%.
      - Seluruh automated feature test presensi (`php artisan test --filter=Presensi`) 76 tests (360 assertions) lulus 100%.

---


### 10. Refactored Codebase, Standardisasi & QA

#### 10.1 Standardisasi System Codebase
- 🟢 **Laravel Pint Code Formatter**: `vendor/bin/pint --format agent` lolos 100% di seluruh file controller, model, view, seeder, dan migration.
- 🟢 **Sentralisasi Design System via `resources/css/app.css`**: Menyatukan seluruh styling CSS komponen, menghapus inline styles, dan merapikan layout Vite native.
- 🟢 **Standardisasi Folder Views (`resources/views/layouts/`)**: Konsolidasi layout, navigasi berbahasa Indonesia, dan pembersihan file *dead-code*.

#### 10.2 Automated Testing Suite
- 🟢 **PHPUnit Test Suite**: Seluruh **150 Feature & Unit Tests** lulus 100% (**707 assertions**) termasuk penambahan test suite `ProfilePasswordValidationTest`.
- 🟢 **Vite Production Assets**: `npm run build` berjalan bersih tanpa error.

#### 10.3 Eliminasi Redundansi & Harmonisasi Validasi Multi-Atribut Bahasa Indonesia Baku, Tab State Persistence & Modal Isolation
- 🟢 **Standardisasi Rule `current_password` & Eliminasi Redundansi Pesan:**
  - **Latar Belakang:** Sebelumnya, saat pengguna mengosongkan kedua kolom pada form ganti kata sandi profil, muncul pesan ganda yang membingungkan: *"Terdapat beberapa kesalahan: current password wajib diisi. kata sandi wajib diisi."*. Hal ini terjadi karena penamaan atribut bawaan bahasa Inggris (`current_password`) belum dipetakan, dan validasi kata sandi lama sebelumnya dilakukan manual via `Hash::check()` dengan session flash terpisah.
  - **Penyelarasan Controller:** Menstandarisasi validasi di `ProfileController`, `MagangDashboardController`, dan `SiswaDashboardController` menggunakan rule bawaan Laravel `'current_password' => ['required', 'current_password']` serta menyelaraskan fallback jika form lama mengirimkan key `old_password`.
  - **Kamus Validasi Indonesia (`lang/id/validation.php`):** Menambahkan ~50 atribut lokalisasi Indonesia (`current_password` $\rightarrow$ "kata sandi saat ini", `password` $\rightarrow$ "kata sandi baru", `old_password` $\rightarrow$ "kata sandi lama", `password_confirmation` $\rightarrow$ "konfirmasi kata sandi", `nama_lengkap`, `no_hp`, `earliest_minutes`, `tolerance_minutes`, `jenjang_paket_id`, `kategori_tutorial_id`, `file_excel`, dll) serta pesan kustom saat kata sandi saat ini salah (*"Kata sandi saat ini tidak sesuai."*).
  - **Tab State Persistence Multi-Role (`admin`, `kepsek`, `tutor`, `magang`, `siswa`):** Menghadirkan inline `@error` helper di bawah input kata sandi dan script auto-switch ke tab "Keamanan Sandi" (`switchProfileTab('keamanan')`) saat error validasi password terdeteksi, sehingga tab tidak kembali ke data profil saat reload.
  - **Isolasi Error Form Modal (`tutor/jadwal_sesi/index.blade.php`):** Memisahkan trigger modal otomatis agar kegagalan upload `file_excel` hanya membuka modal import Excel dan tidak membuka drawer tambah sesi baru.
  - **QA & Testing:** Menambahkan feature test komprehensif `tests/Feature/ProfilePasswordValidationTest.php` yang memvalidasi 4 skenario profil kata sandi dengan hasil 100% PASS (10 assertions).

#### 10.4 Standardisasi Style & Struktur Halaman Presensi Multi-Peran (Karyawan, Tutor, Magang, Siswa)
- 🟢 **Harmonisasi Elemen Card Title, Form Lokasi, & Camera Box Lintas 4 Peran:**
  - **Latar Belakang Anomali Visual:** Pada tampilan presensi Magang dan Siswa, ikon kartu dan teks judul terpisah jauh ke ujung kiri dan kanan kartu. Hal ini disebabkan class `.cardTitle` memiliki properti CSS `display: flex; justify-content: space-between; align-items: center;`. Ketika ikon `<ion-icon>` dan judul `<span>` ditaruh langsung sebagai elemen anak setara tanpa pembungkus, flexbox memisahkan keduanya secara ekstrim. Di sisi lain, pada peran Tutor, kartu lokasi dinamai *"Titik Lokasi Presensi"* (bukan *"Lokasi Presensi Masuk"*), dropdown menggunakan custom input bulky daripada `.select.w-full`, dan instruksi placeholder kamera berbeda redaksi.
  - **Wrapper Semantik `.cardTitleStart`:** Menambahkan aturan CSS `.cardTitleStart, .cardTitle > span:first-child, .cardTitle > div:first-child { display: inline-flex; align-items: center; gap: 10px; }` pada `resources/css/app.css` dan menata ulang HTML di `karyawan`, `tutor`, `magang`, dan `siswa` sehingga icon dan judul selalu berdampingan harmonis, sekaligus mempertahankan slot kanan kartu untuk badge informasi (seperti badge counter riwayat sesi).
  - **Standardisasi Penamaan Baku Kartu:** Menyelaraskan seluruh penamaan kartu kamera presensi:
    1. *Lokasi Masuk*: *"Lokasi Presensi Masuk"* dengan icon `location-outline`.
    2. *Foto Masuk*: *"Foto Presensi Masuk"* dengan icon `camera-outline`.
    3. *Lokasi Pulang*: *"Lokasi Presensi Pulang"* dengan icon `location-outline`.
    4. *Foto Pulang*: *"Foto Presensi Pulang"* dengan icon `camera-outline`.
    5. *Riwayat Sesi / Kehadiran*: *"Riwayat Presensi Hari Ini"* / *"Riwayat Sesi Hari Ini"* dengan icon `time-outline` dan badge hitungan.
  - **Standardisasi Dropdown Titik Lokasi Presensi (`#selectLokasiPresensi`):** Menyelaraskan dropdown pada form presensi Tutor menjadi `.select.w-full` standar, serta menyeragamkan label di seluruh peran: `Pilih Titik Lokasi Presensi <span class="text-danger">*</span>`.
  - **Penyelarasan Petunjuk Kamera & Banner Status Presensi:** Menyeragamkan instruksi placeholder sebelum kamera aktif (*"Ketuk <b>Buka Kamera</b> untuk mengambil foto presensi masuk/pulang."*) dan menyelaraskan status banner *"Belum Melakukan Presensi"* pada Karyawan, Tutor, dan Magang menggunakan class `.statusIcon.blue` dan icon `finger-print-outline`.
  - **QA & Testing:** Aset CSS/JS dikompilasi via `npm run build` (vite v6.4.3), 81 feature test presensi (`php artisan test --filter=Presensi`) lulus 100% (403 assertions), dan Laravel Pint berjalan bersih.

---

## 🛠️ 2. PERUBAHAN & PENGKONDISIAN TEKNIS (INFRASTRUKTUR & VCS)

| No | Nama Perubahan / Fitur | Kategori | Deskripsi & Dampak | Status |
|---|---|---|---|---|
| 1 | **Inisialisasi Remote Repositori Git** | Git & VCS | Repositori Git baru, branch `main`, remote `origin` (`https://github.com/4lliiifffff/pengembangan-presensi-pkbmpikat.git`), commit/push. | 🟢 Selesai |
| 2 | **Migrasi Baseline Codebase `presensi-pkbmpikat`** | Core Setup | Memindahkan seluruh kode proyek lama ke dalam repositori pengembangan baru. | 🟢 Selesai |
| 3 | **Penyesuaian Kompatibilitas Dependensi PHP 8.5** | Environment | Konfigurasi `composer.json` & paket `maatwebsite/excel`, `barryvdh/laravel-dompdf` di PHP 8.5. | 🟢 Selesai |
| 4 | **Pemasangan & Konfigurasi Laravel Boost MCP** | AI & Tooling | Instalasi dev `laravel/boost` dan konfigurasi file `AGENTS.md`. | 🟢 Selesai |
| 5 | **Implementasi Web Push Service & VAPID Tooling** | Push Service | Menambahkan `minishlink/web-push`, command `webpush:vapid`, dan integrasi Service Worker PWA v2. | 🟢 Selesai |
| 6 | **Master Kategori & Skema Tarif SK Kepala PKBM** | Payroll SK | Migrasi `kategori_tutorials`, seeder 6 skema SK, dynamic snapshot resolver, dan eliminasi form manual. | 🟢 Selesai |
| 7 | **UI/UX Excellence & Unified Dialog System** | Frontend | Standardisasi layout dashboard, sticky navigation, unified modern dialog/toast, dan form izin responsif. | 🟢 Selesai |
| 8 | **Master Kelas Terstruktur & Deteksi Otomatis Sesi Gabungan** | Core Presensi | Master kelas Paket A (1-6), B (7-9), C (10-12) & auto-detect multi-rombel vs 1 rombel reguler. | 🟢 Selesai |
| 9 | **Total Refactoring `tarif_per_jam` & Skema Terstruktur `kelas`** | Database Refactor | Drop `siswas.tarif_per_jam`, tambah `kelas.tingkat` (varchar 50) untuk modularitas Vokasi/Paket baru. | 🟢 Selesai |
| 10 | **Refactoring Foreign Key Relasional `kelas.jenjang_paket_id`** | Database Integrity | Migrasi Foreign Key murni `kelas.jenjang_paket_id` $\rightarrow$ `jenjang_pakets.id` dengan ON DELETE SET NULL. | 🟢 Selesai |
| 11 | **Penguatan Integrasi Murid > Kelas > Paket & Anti Data-Loss** | Academic Lifecycle | Status siklus siswa (`aktif`, `alumni`, `cuti`, `nonaktif`), SoftDeletes (`deleted_at`), dan migrasi rombel saat hapus jenjang. | 🟢 Selesai |
| 12 | **Penjadwalan Sesi Pengganti (*Make-Up Class*) & Master Lokasi** | Schedule & Attendance | Tabel `jadwal_sesis`, kalender bulanan, toleransi jam fleksibel, auto-complete sesi kamera presensi, dan bottom nav sync. | 🟢 Selesai |
| 13 | **Master Titik Lokasi Presensi Multi-Geofence & Pemilihan Radius** | Geofencing & Location | Tabel `lokasi_presensis`, CRUD Admin lokasi + radius meter per titik, dropdown pemilih titik di kamera presensi, dan validasi Haversine per lokasi. | 🟢 Selesai |
| 14 | **Perbaikan Aksesibilitas Kontras Tombol & Navigasi Ikon** | UI/UX Polish | Penyelarasan styling tombol `.btnNavMaps` agar selalu kontras terbaca dan background icon Jadwal Shift di nav bawah Admin. | 🟢 Selesai |
| 15 | **Modul Portal & Presensi Mandiri Siswa PKBM** | Student Self-Attendance | Autentikasi siswa, tabel `presensi_mandiri_siswas`, dashboard ringkasan, kamera selfie Leaflet geofencing, riwayat, dan profil siswa. | 🟢 Selesai |
| 16 | **Sinkronisasi Otomatis Akun Siswa & Users (Observer & Lifecycle)** | User-Student Sync | `SiswaObserver` auto-provisioning akun `users` saat tambah siswa, auto-sync data nama/kontak, auto-deactivate saat nonaktif/soft-delete, dan reset password admin. | 🟢 Selesai |
| 17 | **Penyelarasan Desain & Responsivitas Modul Mahasiswa Magang (PKL)** | UI/UX & Responsive | Standarisasi seluruh view `admin/magang` (index, create, edit, presensi) mengikuti design system modern `admin/karyawan` dengan *account-stats-grid*, *laporanFilterCard*, *laporanTable*, dan *mobile-card-list*. | 🟢 Selesai |
| 18 | **Standardisasi CRUD Kategori Tutorial & Tarif SK (Full-Page Navigation)** | UI/UX & Flow | Refactoring CRUD Kategori Tutorial dari modal popup menjadi halaman `create.blade.php` dan `edit.blade.php` terpisah yang konsisten dengan standar modul Admin lainnya. | 🟢 Selesai |
| 19 | **Standardisasi Styling Tombol Ekspor & Impor Agenda (`/jadwal`)** | UI/UX Consistency | Memperbarui tombol Export Excel (`btn-action-success`), Import Agenda (`btn-action-info`), Tambah Agenda (`profileBtnPrimary`), serta tombol modal import dan download template agar selaras dengan modul Karyawan dan Siswa. | 🟢 Selesai |
| 20 | **Desentralisasi Jadwal Rutin Tutor & Reschedule Terstruktur (Opsi 2)** | Schedule & Reschedule | Admin tidak wajib buat jadwal; Tutor dapat membuat pola rutin mingguan (fleksibel `berlaku_sampai`) atau sesi sekali lewat modal terpadu 2-in-1, mengelola pola rutin sendiri, serta reschedule sesi via Opsi 2 (sesi lama dibatalkan dengan alasan, sesi baru dibuat bertipe pengganti dengan Web Push ke siswa). | 🟢 Selesai |
| 21 | **Penyelarasan Style & Integrasi Lintas-Modul Halaman Jadwal & Jadwal-Sesi** | UI/UX & Integration | Menyatukan tab navigasi sub-menu (`.calendarNavTabsContainer`), lebar kontainer (`max-w-4xl`), grid kalender multi-dot (sesi biru + agenda amber), banner pengumuman PKBM di jadwal sesi, ringkasan sesi murid di agenda PKBM, dan sub-tab di panel Admin. | 🟢 Selesai |
| 22 | **Fitur Quick Login & Role Switcher Multi-Role Pengujian** | Developer & QA Experience | Panel demo login 5 role di `auth/login` (1-klik instan & auto-fill credentials), rute GET cepat `/quick-login/{role}`, floating/topbar *Quick Role Switcher* ⚡, dan auto-provisioning fallback user/siswa. | 🟢 Selesai |
| 23 | **Standardisasi Arsitektur Upload, Storage Disk & Eliminasi Redundansi** | Storage & File System | Menghapus prefix `'uploads/'` di seluruh controller, konsolidasi direktori `storage/app/public/uploads/*` ke root disk publik (`foto_karyawan/`, `presensi/`, `presensi_karyawan/`, `presensi_siswa/`, `profiles/`), hapus folder redundan `uploads/`, sambung ulang symlink `public/storage`, standarisasi Eloquent Accessors (`foto_mulai_url`, `foto_selesai_url`, `foto_url`), perbarui seeder `RealDataSeeder`, dan ganti pemanggilan raw `asset()` di Blade. | 🟢 Selesai |
| 24 | **Standardisasi Persona Akun Demo Seeder & Antarmuka Cepat (Quick Login)** | Testing & Demo Data | Menyelaraskan nama 5 persona utama: Admin (Kak Tasya), Kepala Sekolah (Bu Dara), Tutor (Kak Tari), Mahasiswa Magang (Alif), dan Murid/Siswa (Zeldi) pada seluruh seeders (`UserRoleSeeder`, `AdminSeeder`, `MagangSeeder`, `SiswaUserSeeder`, `SiswaSeeder`), kartu login cepat (`auth/login`), floating dropdown *Quick Role Switcher*, controller `AuthWebController`, placeholder form admin, dan unit test. | 🟢 Selesai |
| 25 | **Kebijakan Bebas Radius Presensi untuk Role Admin & Kepala Sekolah** | Geofencing & Policy | Menonaktifkan batasan radius presensi geofence khusus untuk peran Admin (`admin`) dan Kepala Sekolah (`kepala_sekolah`) agar fleksibel melakukan absensi saat bertugas dinas luar, rapat koordinasi, atau ada keperluan mendesak. Koordinat GPS riil tetap tercatat, feedback peta Leaflet menampilkan status `Bebas Radius Aktif (Tugas Dinas/Rapat)` dengan radar dot `pulse-blue`, banner edukasi role, dan 100% lulus pengujian otomatis `GeofencingTest`. | 🟢 Selesai |
| 26 | **Perbaikan Pelacakan Lokasi Presensi Pulang & Robust Geolocation Fallback** | Geofencing & Bugfix | Mengatasi kegagalan pelacakan lokasi saat presensi pulang akibat koordinat target undefined (dropdown lokasi tidak ada saat checkout), menghilangkan uncaught exception di Leaflet, menghapus class `.d-none` saat inisialisasi peta, auto-trigger `invalidateSize()`, serta memperbaiki deteksi moda tutor (`isSekolahModa`) agar sesi daring/kunjungan tidak salah memicu peringatan geofence. | 🟢 Selesai |
| 27 | **Harmonisasi Styling Status Siap Pulang & Desain Ramah Mata (Mobile)** | UI/UX & Responsive | Menghilangkan duplikasi banner bertumpuk dengan warna kontras keras (`text-blue-900`, `bg-blue-50`, oranye vs biru), menggantikannya dengan satu kartu ringkas terpadu `.card.border-base.bg-card-alt.rounded-2xl`, badge lembut `.badge.bg-success-light.text-success`, tipografi berbasis token CSS `var(--text)` / `var(--muted)`, serta tata letak flexbox responsif tanpa *horizontal overflow* pada ponsel. | 🟢 Selesai |
| 28 | **Penyelarasan Styling Tema Banner Akses Fleksibel & Binding Dark Mode Tailwind v4** | CSS & Theme Bugfix | Menambahkan direktif `@custom-variant dark (&:where([data-theme=dark], [data-theme=dark] *));` pada `resources/css/app.css` agar Tailwind CSS v4 tidak menerapkan class `dark:*` berdasarkan preferensi OS (`prefers-color-scheme: dark`) saat web aplikasi berada pada tema terang (`data-theme="light"`). Menstandarisasi banner *Akses Fleksibel (Bebas Radius) Aktif* menggunakan class `.statusBanner.flexible` dan badge `.badge-flexible` dengan variabel warna `var(--text)`, `var(--muted)`, dan `var(--card)` sehingga 100% harmonis dan kontras optimal pada tema terang maupun tema gelap. | 🟢 Selesai |
| 29 | **Optimalisasi Layout Spacing & Responsivitas Mobile Dashboard Admin** | UI/UX & Responsive | Memperbaiki bug penutupan tag pembungkus `.laporanHeader` yang memicu *nested double-padding* pada mobile, menyelaraskan kartu ringkasan KPI (`.summaryCard` & `.summarySub`), menambahkan pintasan menu cepat operasional Admin (`.adminQuickSection` & `.adminQuickGrid`), memodernisasi grafik mingguan dengan indikator angka real-time (`.barChart`, `.barCount`), serta menerapkan layout adaptif ergonomis pada kartu aktivitas presensi (`.activityRow`) di layar $\le 540$px. | 🟢 Selesai |
| 30 | **Standardisasi Desain Empty State Tabel & Kartu Mobile (Design System 5 Role)** | UI/UX & Responsive | Harmonisasi gaya visual *empty state* dengan mengadopsi wadah pill badge berkontur lembut (`.tableEmptyIconWrap`, 52px, border-radius 16px, background aksen transparan, tema terang & gelap) menggantikan ikon polos 44px (`.tableEmptyIcon`), menghadirkan komponen `.tableEmptyCard` untuk mobile card list, serta refactoring menyeluruh pada seluruh view tabel/kartu kosong di 5 peran pengguna: **Admin** (`laporan`, `karyawan`, `siswa`, `jadwal_rutin`, `jadwal_kerja`, `lokasi_presensi`, `magang`, `jenjang_paket`, `kategori_tutorial`, `kelas`, `izin`, `payroll`), **Kepala Sekolah** (`presensi`, `pengajuan_izin`, `lupa_lapor`, `laporan`, `dashboard`), **Tutor** (`riwayat`, `payroll`, `dashboard`), **Siswa** (`riwayat`, `dashboard`), dan **Magang** (`riwayat`, `dashboard`) agar 100% konsisten, modern, dan responsif. | 🟢 Selesai |
| 31 | **Pembatasan Kamera Presensi Selfie (Khusus Kamera Depan & Eliminasi Flip)** | Camera & Security | Membatasi sistem pengambilan foto presensi multi-role (Tutor, Karyawan/Admin, Magang, Siswa) agar secara ketat hanya menggunakan kamera depan (`facingMode: { ideal: 'user' }`), menghapus tombol ganti/tukar kamera dari floating toolbar `#camControlBar`, mengunci orientasi cermin selfie, dan mencegah manipulasi presensi via kamera belakang. | 🟢 Selesai |
| 32 | **Perbaikan Dependency Injection & ArgumentCountError Presensi Magang** | Backend Bugfix | Memperbaiki bug `ArgumentCountError` pada `MagangPresensiController@foto` ketika dipanggil internal oleh `index()` tanpa argumen. Menginjeksi `ShiftPresensiService` via constructor property promotion dan menyediakan default parameter nullable fallback, serta melengkapi test assertion untuk `route('magang.presensi')`. | 🟢 Selesai |
| 33 | **Integrasi Multi-Geofence Titik Lokasi Presensi pada Penjadwalan & Pelacakan Lintas Peran** | Schedule & Geofence | Migrasi `lokasi_presensi_id` pada `jadwals`, `jadwal_rutins`, dan `jadwal_sesis`. Relasi Eloquent, helper `lokasiRingkasan()` dan `lokasiPetaUrl()`, propagasi otomatis pola rutin ke sesi kalender, dukungan ganti titik lokasi saat reschedule tutor, integrasi impor Excel jadwal, pemilih titik presensi resmi pada admin & tutor, serta auto-select & geofence locking presensi mandiri siswa (`targetLokasi`). Dilengkapi 5 unit/feature test komprehensif di `JadwalLokasiTrackingTest` lulus 100%. | 🟢 Selesai |
| 34 | **Penanganan Presensi Tanpa Clock-Out Lintas Hari (Fault-Tolerant & Actionable Warning Banner)** | Attendance Recovery | Deteksi sesi lampau belum checkout (`$unclosedPastSession`), non-blocking clock-in hari H+1, banner interaktif dengan 1-klik pre-fill Lupa Lapor (tutor) & konfirmasi WhatsApp (karyawan/magang), sinkronisasi status `jadwal_sesis` ke `'selesai'` dan kelayakan payroll otomatis saat disetujui Kepala Sekolah. Dilengkapi 5 automated tests di `UnclosedPresensiHandlingTest` lulus 100%. | 🟢 Selesai |
| 35 | **Refactoring Penamaan Tabel Database Bahasa Indonesia Baku (Singular & Eliminasi Double Underscore)** | Database Architecture | Refactoring penamaan 15 tabel domain operasional PKBM agar tidak menggunakan akhiran plural `-s` bahasa Inggris (`jadwal_kerjas` $\rightarrow$ `jadwal_kerja`, `siswas` $\rightarrow$ `siswa`, `tutors` $\rightarrow$ `tutor`, `presensis` $\rightarrow$ `presensi`, dll) serta menghilangkan double underscore (`kepala__sekolahs` $\rightarrow$ `kepala_sekolah`), dengan tetap mempertahankan tabel bawaan autentikasi Laravel `users` sesuai preferensi. Seluruh model Eloquent (`$table`), rules validasi controller (`exists:` / `unique:`), pengecekan dinamis `Schema::has...`, seeder, dan 20+ file unit/feature test diselaraskan 100%. | 🟢 Selesai |
| 36 | **Penyelarasan Spacing & Responsivitas Mobile Halaman Admin Kelas & Form Master Jenjang (`/admin/kelas` & `/admin/jenjang-paket/create`)** | UI/UX & Responsive | Menghilangkan tampilan sesak/rapat pada `/admin/kelas` dan `/admin/jenjang-paket/create`. Menghadirkan toolbar filter responsif `.kelas-toolbar-card` dengan horizontal scroll pill tabs (`.kelas-tabs-wrapper`), search input terintegrasi dengan tombol clear, banner indikator filter aktif, perombakan kartu kelas menjadi `.kelasCardModern` dengan avatar gradien, info chips tingkat & siswa terstruktur, serta form master jenjang (`create` & `edit`) dengan `.form-grid-responsive` 2-kolom, margin antar-elemen lapang, `.form-field-label`, helper text edukatif, toggle status aktif elegan, dan `.form-action-footer` adaptif mobile. | 🟢 Selesai |
| 37 | **Penyelesaian Crash Izin Lokasi/Kamera pada Mobile APK & Penamaan `PresensiPKBMPikat-v1.0`** | Mobile APK & Hardening | Mengatasi bug force-close / keluar sendiri saat pengguna menyetujui izin lokasi di Capacitor Android. Solusi: (1) native pre-permission request di `MainActivity.onCreate()` (`CAMERA`, `ACCESS_FINE_LOCATION`, `ACCESS_COARSE_LOCATION`, `POST_NOTIFICATIONS`), (2) sequential permission flow & graceful GPS fallback (8s high accuracy $\rightarrow$ 10s coarse) di seluruh view presensi foto (Tutor, Karyawan, Magang, Siswa), (3) perbarui nama aplikasi menjadi **`PresensiPKBMPikat-v1.0`** pada `capacitor.config.json` & `strings.xml`, sinkronisasi via `npx cap sync android`, dan kompilasi debug APK siap pasang (`mobile-apk/PresensiPKBMPikat-v1.0.apk`). | 🟢 Selesai |
| 38 | **Standardisasi Style & Dimensi Tombol Action Header Payroll (`admin.payroll.index`)** | UI/UX Consistency | Menyelaraskan tombol "Log Presensi KBM" menjadi `.profileBtnPrimary.btn-action-info.btn-header-action` (latar cyan-blue solid, teks putih, ikon kontras) serta mengunci ketinggian kelima tombol secara mutlak (`height: 42px !important; min-height: 42px !important; max-height: 42px !important; line-height: 1 !important; padding: 0 16px !important;`) dan wrapper `<form>` (`height: 42px !important;`) di `resources/css/app.css` agar seluruh tombol berdimensi 100% presisi sama di desktop maupun responsif mobile. | 🟢 Selesai |
| 39 | **Penyelarasan Presisi Wrapper & Leaflet Map Container (Seamless Edge-to-Edge)** | UI/UX & Map Styling | Menghilangkan celah kosong (blank gap) pada `.mapBox` kamera presensi (Tutor, Karyawan, Magang, Siswa) akibat tinggi fixed `220px` pada `#leafletMap.map-camera-box`, menyelaraskannya ke `width: 100% !important; height: 100% !important; border-radius: inherit !important;` dengan hardware-accelerated clipping `isolation: isolate; transform: translateZ(0);` serta menyempurnakan kontainer `.map-modal-leaflet`, `.pickerMapWrapper`, dan `.overview-map-frame` agar map mengisi wadah secara presisi dan pas. | 🟢 Selesai |
| 40 | **Redesain Responsif & Ergonomis Tombol Perbarui Lokasi Presensi (`.mapToolbar` / `.btnRefreshLocation`)** | UI/UX & Mobile Ergonomics | Menstandarisasi tombol di 7 titik view presensi kamera lintas 4 peran pengguna (Tutor, Karyawan, Magang, Siswa) dengan class terpadu `.btnRefreshLocation`, ikon `<ion-icon name="locate-outline">`, dan teks baku *"Perbarui Lokasi"*. Menata ulang tata letak `.mapToolbar` agar responsif penuh (`width: 100%`, tinggi sentuh 46px untuk kenyamanan jempol di layar mobile $\le 640$px), animasi hover rotasi ikon 45°, serta kontras tinggi tema terang dan tema gelap. | 🟢 Selesai |
| 41 | **Migrasi Domain & Penyelarasan Host Target Aplikasi (`kehadiran.pkbmpikat.com`)** | Domain & Environment | Memperbarui target URL server Capacitor Mobile APK dari `https://absen.pkbmpikat.com` ke `https://kehadiran.pkbmpikat.com`, menyelaraskan aset native Android (`capacitor.config.json`), sinkronisasi `npx cap sync android`, serta konfigurasi `APP_URL=https://kehadiran.pkbmpikat.com` dan `SANCTUM_STATEFUL_DOMAINS` di `.env` dan `.env.example`. | 🟢 Selesai |
| 42 | **Pembaruan Aplikasi Mobile Android Menjadi Versi v1.1 (`PresensiPKBMPikat-v1.1`)** | Mobile APK & Release | Menaikkan versi aplikasi menjadi v1.1 (`package.json` 1.1.0, `appName` "PresensiPKBMPikat-v1.1", `versionCode 2`, `versionName "1.1"`), sinkronisasi aset Capacitor, dan kompilasi ulang paket APK via Gradle (`mobile-apk/PresensiPKBMPikat-v1.1.apk`) terhubung langsung ke `https://kehadiran.pkbmpikat.com`. | 🟢 Selesai |
| 43 | **Sinkronisasi Otomatis Titik Lokasi Presensi Sesi Terjadwal & Pre-Selection Siswa** | Schedule & Geofence Sync | Saat tutor/siswa mengakses presensi dari jadwal atau memilih sesi terjadwal, titik lokasi presensi otomatis terpilih di dropdown, radar & geofence map Leaflet otomatis terpusat ke lokasi yang ditentukan pada jadwal, murid otomatis tercentang, dan presensi otomatis terhubung ke `jadwal_sesi_id`. Dilengkapi automated test suite lulus 100%. | 🟢 Selesai |
| 44 | **Perbaikan Styling Halaman Login & Eliminasi Scroller Ganda (Single Unified Scroller)** | UI/UX & CSS Bugfix | Menghilangkan dua scrollbar vertikal pada halaman login dengan mengisolasi ambient glow ke dalam container fixed (`.login-bg-glow`), menghapus `overflow-x: hidden` pemicu auto-scroll pada `.login-wrapper`, serta menetapkan satu scroller alami pada `html.login-html, body.login-page`. | 🟢 Selesai |
| 45 | **Integrasi Single Sign-On (SSO) Terpadu Presensi Pikat & SIMPIKAT (Inbound & Outbound)** | Authentication & SSO | Integrasi autentikasi terpusat dua arah berbasis *One-Time HMAC-SHA256 Signed Token* antara portal utama SIMPIKAT (`pkbmpikat.com`) dan Presensi PKBM Pikat (`kehadiran.pkbmpikat.com`). Endpoint Inbound `/sso/simpikat` dengan JIT Provisioning multi-peran & mitigasi session fixation, rute outbound `/sso/ke-simpikat` untuk kembali ke SIMPIKAT, panduan integrasi `docs/panduan_integrasi_sso_simpikat.md`, dan 7 automated tests di `SimpikatSsoAuthTest` lulus 100%. | 🟢 Selesai |
| 46 | **Eliminasi Redundansi & Harmonisasi Validasi Multi-Atribut Bahasa Indonesia Baku, Tab State Persistence & Modal Isolation** | Validation & UX Polish | Menghilangkan pesan validasi ganda & ambigu (*"current password wajib diisi. kata sandi wajib diisi."*). Standardisasi aturan `current_password` di controller profil (Admin, Kepsek, Tutor, Magang, Siswa), pemetaan kamus atribut ~50 field di `lang/id/validation.php`, penyimpanan state tab profil otomatis ke "Keamanan Sandi" saat error, pesan spesifik kata sandi salah, dan isolasi modal error import Excel jadwal tutor. | 🟢 Selesai |
| 47 | **Perbaikan Undefined Variable `$lokasiPresensis` pada Presensi Magang (`MagangPresensiController@foto`)** | Backend Bugfix | Memperbaiki bug `ErrorException: Undefined variable $lokasiPresensis` pada `MagangPresensiController@foto`. Menambahkan import model `LokasiPresensi` dan inisialisasi query `$lokasiPresensis = LokasiPresensi::active()->orderBy('nama_lokasi')->get();` untuk mengisi dropdown titik lokasi absen magang/mitra di view `magang/presensi_foto.blade.php`. Terverifikasi 100% lulus seluruh unit & feature test `MagangRoleAndPresensiTest`. | 🟢 Selesai |
| 48 | **Pengetatan Validasi Jadwal Presensi Siswa (Strict Schedule Gating) & Redesain Layout Responsif Mobile** | Schedule Enforcement & UI/UX | Menegakkan kebijakan presensi ketat via `config('presensi_sk.strict_schedule_gating')` (default `true`) di mana siswa wajib memiliki jadwal sesi aktif hari ini (`!$todaySesi`) untuk dapat melakukan presensi mandiri. Jika database jadwal kosong atau siswa tidak terjadwal hari ini, tombol dan form kamera presensi terkunci otomatis. Mengadopsi styling `.statusBanner.danger` dan empty state card `.tableEmptyIconWrap.rose` yang rapi, modern, dan ergonomis di perangkat mobile. Dilengkapi automated unit & feature tests di `JadwalRutinAndPresensiGatingTest` dan `SiswaRoleAndPresensiTest` lulus 100%. | 🟢 Selesai |
| 50 | **Pusat Laporan &amp; Rekapitulasi Terpadu (All-in-One Reporting &amp; Analytics Hub)** | Reporting &amp; Analytics Hub | Integrasi menyeluruh pelaporan 4 entitas pengguna (Tutor, Siswa, Pegawai, Magang), rekapitulasi perizinan/lupa lapor, generator matriks buku induk bulanan (tanggal 1–31) berstandar Dapodik &amp; Akreditasi BAN PDM, visual analytics Chart.js (tren harian, komposisi moda, jenjang), ekspor PDF A4 Landscape resmi ber-KOP &amp; tanda tangan pimpinan, ekspor Excel terpadu, dan automated test suite (`LaporanPresensiTerpaduTest` 7 passed, 47 assertions). | 🟢 Selesai |
| 51 | **Standardisasi Dropdown Searchable &amp; Suite Antarmuka Mobile Responsif (Searchable Dropdown System)** | UI/UX &amp; Mobile Ergonomics | Engine murni Vanilla JS berkecepatan tinggi (`searchable-select.js`), sinkronisasi dua arah ke native `<select>`, pencarian instan dengan highlight teks cocok, navigasi keyboard lengkap, styling CSS Design System &amp; Dark Mode (`searchable-select.css`), serta transformasi mobile khusus menjadi **Bottom Sheet Drawer** layar sentuh ($\le 640$px) dengan font 16px anti-zoom iOS dan touch target min 48px. | 🟢 Selesai |
| 53 | **Standardisasi Entitas Murid & Refaktorisasi Arsitektur Multi-Peran (Routes, Models, Views, Controllers, Seeders, Observers)** | Entity Standardization & Architecture | Standardisasi komprehensif istilah & entitas `Murid` menggantikan `Siswa` pada seluruh lapisan sistem: model kanonikal `Murid.php`, relasi `Presensi`, `Tutor`, `Kelas`, controller `MuridController`, `MuridPresensiController`, `AdminMuridController`, rute `/murid/*` dengan backward-compatibility layer `/siswa/*`, seeders (`MuridSeeder`, `MuridUserSeeder`), observer `MuridObserver`, Blade views terkompilasi bersih (0 error), navigasi terpadu, dan test suite 212 tests lulus 100% (1023 assertions). | 🟢 Selesai |
| 54 | **Skema Dinamis Tarif Flat Per Pertemuan (`is_flat_pertemuan`) pada Payroll SK & Pengelompokan Pertemuan Multi-Murid (`kode_pertemuan` - Opsi A)** | Payroll SK & Database Architecture | Migrasi kolom `is_flat_pertemuan` pada `kategori_tutorial` serta `kode_pertemuan` dan `is_flat_pertemuan_snapshot` pada `presensi`. Admin dapat mengatur secara dinamis apakah suatu jenis layanan dihitung **Flat Per Pertemuan (Rp 75.000/sesi tanpa dikali jumlah murid)** atau **Per Murid**. `PayrollService` mengonsolidasikan sesi multi-murid menjadi 1 baris rincian pertemuan yang memuat daftar nama murid hadir dengan 1 subtotal flat di seluruh tampilan Payroll (Admin, Kepsek, Tutor, Slip Gaji PDF, & Rekap Anggaran). | 🟢 Selesai |
| 55 | **Perbaikan Pemilihan Otomatis Sesi Terjadwal Multi-Murid pada Kamera Presensi & Sinkronisasi Dashboard Lintas Peran** | Schedule Sync & Multi-Role Dashboard | Mengelompokkan `$scheduledSessionsToday` menjadi `$scheduledSessionGroups` dengan array `siswa_ids` pada `PresensiFotoController` & `tutor/presensi_foto.blade.php` sehingga jadwal dengan $>1$ murid otomatis memilih seluruh murid terjadwal, memfilter murid lain dengan banner interaktif `#scheduledSiswaFilterBanner` (*"Tampilkan Semua Murid"*), menautkan seluruh `JadwalSesi` saat clock-in/clock-out, serta menyelaraskan pengelompokan sesi/pertemuan di Dashboard Tutor, Admin, Kepala Sekolah, dan `AnalyticsService`. Dilengkapi pengujian otomatis `DynamicKategoriTutorialPayrollTest` (22 passed, 130 assertions). | 🟢 Selesai |
| 56 | **Pengaturan Kebijakan Toleransi Waktu Presensi Terpusat & Eliminasi Redundansi Shift Magang** | Attendance Policy & Architecture | Penambahan entitas `pengaturan_presensi` dan panel admin `/admin/pengaturan-presensi` untuk mengonfigurasi batas awal buka masuk (`earliest_minutes`), toleransi keterlambatan (`tolerance_minutes`), dan batas kepulangan menit sebelum jam selesai (`early_checkout_minutes`) secara seragam untuk Tutor, Murid, dan Magang. Menghapus input redundan per-shift pada master `jadwal_kerja`, menyelaraskan evaluasi waktu checkout pada `ShiftPresensiService`, serta memperbaiki bug fallback durasi piket magang 0 jam di `JadwalKerjaController`. Terverifikasi 27 feature tests lulus 100% (139 assertions). | 🟢 Selesai |
| 57 | **Perluasan Otoritas Verifikasi Lupa Lapor (Dual-Authority Review), Penyelarasan UI Tab Perizinan, & Banner Sesi Lampau Responsif** | Attendance Workflow & UI Consistency | Memberikan hak akses penuh kepada Super Admin (selain Kepala Sekolah) untuk menyetujui atau menolak pengajuan kehadiran retroaktif Tutor (`admin.lupa-lapor.*`), penambahan form aksi langsung pada Tab Perizinan di Laporan Presensi Terpadu, redesain banner peringatan presensi lampau (`#bannerUnclosedPastDashboard`) dengan `.dashboardBannerWrapper` agar memiliki padding proporsional (anti-rapat ke tepi layar) dan tombol responsif mobile, serta sinkronisasi SRS v1.1.8 dan BPMN PB-17. | 🟢 Selesai |
| 58 | **Solusi Ganda Pemulihan Presensi Magang (Lupa Lapor Mandiri Magang & Aksi Koreksi Jam Pulang Admin)** | Multi-Role Attendance Recovery | Perluasan skema `pengajuan_lupa_lapor` untuk multi-role (nullable tutor/murid, foreign key `user_id`, kolom `role` & `foto_bukti`), implementasi portal pengajuan lupa lapor mandiri mahasiswa magang (`/magang/lupa-lapor`), penyediaan aksi langsung Koreksi Jam Pulang Magang oleh Admin (`/admin/magang/presensi/{id}/koreksi`), serta sinkronisasi otomatis status kehadiran penuh pada tabel `presensi_karyawan`. Terverifikasi 5 automated tests lulus 100% di `MagangLupaLaporDanKoreksiTest`. | 🟢 Selesai |
| 59 | **Penjadwalan Kerja Fleksibel, Moda WFH Magang, & Perbaikan Evaluasi Prioritas Shift Presensi** | Flexible Schedule & WFH | Implementasi tabel `jadwal_kerja_karyawan`, kolom `is_wfh` & `catatan_wfh` pada `presensi_karyawan`, portal penugasan WFH/WFO per tanggal/rentang tanggal oleh Admin (`/admin/magang/{magang}/jadwal`), method `MagangController::show()`, bypass radius geofence otomatis saat WFH, perbaikan prioritas shift ditugaskan (`assignedShift`) di `ShiftPresensiService`, serta penyelarasan UI responsif mobile dan ikonografi seluruh sistem. | 🟢 Selesai |
| 60 | **Comprehensive System Audit, Security Hardening, Database Integrity & Performance Optimization** | Security & System Audit | Audit menyeluruh 10 domain: isolasi database test suite (`sqlite :memory:` + `DateOnlyCast`), penghapusan bypass `app.debug` pada Quick Login, revokasi paksa sesi akun nonaktif di `RoleMiddleware`, proteksi *One-Time Nonce Replay* SSO SIMPIKAT, perbaikan `HasApiTokens` Sanctum, sanitasi nama file upload anti-path traversal, anti-Fake GPS karyawan, proteksi Open Redirect dokumen izin, mitigasi DOM XSS, transaksi atomik & deduplikasi presensi, perbaikan sinkronisasi izin/lupa lapor tutor & magang (Admin & Kepsek), serta eliminasi N+1 query di laporan, analitik, dan payroll. Terverifikasi **285 tests (1349 assertions) lulus 100%**. | 🟢 Selesai |
| 61 | **Remediasi Lanjutan Audit Produksi: Proteksi IDOR Lintas Tutor, SSRF WebPush, Snapshot Honor Lupa Lapor, Idempotensi Verifikasi, & Standardisasi Design System** | Security, Business Logic & UI/UX | Penutupan celah IDOR `siswa_id` lintas tutor (`PresensiFotoController`, `Tutor/LupaLaporController`, `JadwalSesiController`, `JadwalSesiImport`), penghapusan pengecualian CSRF `'login'` & pengetatan kondisional `trustProxies` di `bootstrap/app.php`, validasi endpoint WebPush HTTPS non-private IP anti-SSRF, pengisian otomatis snapshot honor (`nominal_honor_snapshot`, `durasi_pilihan`) saat verifikasi Lupa Lapor di `PresensiService`, guard idempotensi `status !== 'pending'` pada verifikasi Izin/Lupa Lapor, transaksi `lockForUpdate()` clock-in karyawan/magang, pembersihan sesi masa depan saat jadwal rutin dinonaktifkan/dihapus, serta komponen Blade standar (`<x-validation-errors>`, `<x-status-badge>`, `<x-empty-state>`, `<x-modal>`) dan guard double-submit global. Terverifikasi **290 tests (1369 assertions) lulus 100%**. | 🟢 Selesai |
| 62 | **Penggajian Multi-Peran, Honor Kehadiran Harian Pegawai (Rp 25.000/hari) & Modul Lembur/Rapat Sesi Flat** | Multi-Role Payroll & Overtime | Menambahkan honor harian pegawai Rp 25.000/hari (`users.honor_harian`), modul sesi lembur/rapat flat (`kategori_lembur`, `kegiatan_lembur`, `presensi_lembur`, perluasan `payroll_items`), service multi-peran (`LemburService`, `PayrollService`), antarmuka manajemen admin/kepsek, portal lembur tutor, tab switcher payroll admin, slip gaji PDF multi-peran, dan pintasan navigasi bawah. Terverifikasi **312 tests (1443 assertions) lulus 100%**. | 🟢 Selesai |
| 63 | **Audit Menyeluruh & Remediasi Integritas Lembur, Payroll Terkunci, SSO Kepala Sekolah, & Integrasi SIMPIKAT** | Security, Business Logic & Integration | Perbaikan 4 temuan kritis, 7 tinggi, 6 sedang, dan 3 rendah: fix crash HTTP 500 array `lembur_items` di slip PDF & payroll tutor, pemisahan item `lembur_rapat` vs `kbm` pada periode terkunci (`buildTutorPayrollFromLockedPeriod`), validasi upload foto & unique index `(kegiatan_lembur_id, user_id)` pada `presensi_lembur`, alur undangan rapat `menunggu` hingga check-in aktual, guard idempotensi/anti-self-approval/locked-period pada verifikasi lembur, perbaikan pemetaan role `kepala_sekolah` pada SSO SIMPIKAT, input `honor_harian` di Manajemen Karyawan, syarat `jam_selesai` honor harian pegawai, rekonsiliasi Excel/PDF rekap multi-peran, `KategoriLemburSeeder`, serta penguatan idempotensi kas pegawai & validasi kecocokan tutor/periode di SIMPIKAT. Terverifikasi **354 tests (1741 assertions) di Presensi Pikat & 5 tests (36 assertions) di SIMPIKAT lulus 100%**. | 🟢 Selesai |
| 63 | **Penyelarasan Style & Responsivitas Mobile Modul Lembur dan Ekspor Payroll Pegawai SIMPIKAT** | UI/UX & Responsive | Penyelarasan style halaman `/admin/lembur` (filter card konsisten, card pengganti tabel di mobile, badge status lembut), halaman `/tutor/lembur` (dual view desktop/mobile card, style upload file konsisten), serta perbaikan tab navigation payroll (`Honor Mengajar Tutor (KBM)` & `Honor Pegawai`) dan tombol ekspor `SIMPIKAT JSON` & `SIMPIKAT CSV` pada `/admin/payroll?tab=pegawai` (grid 2-kolom mobile, anti-overflow, touch-friendly min 38px, font auto-scaling). Terverifikasi 100% lulus seluruh test suite. | 🟢 Selesai |

---

## 📌 3. REKAPITULASI DOKUMEN & ACTION PLAN SELANJUTNYA

### Item Backlog Terencana (Fase Lanjutan):
- **Master Asesmen & Tugas Penunjang Khusus**: Tabel `honor_asesmens` & `honor_penunjangs` (soal STS/SAS, periksa berkas, pengawasan ujian, pengisian rapor, outing/kegiatan luar).
- **Secure Storage Foto Presensi**: Pemindahan direktori foto sensitif ke `storage/app/private/` dengan *Temporary Signed URL*.
- **Notifikasi WhatsApp Gateway**: Pengiriman notifikasi kehadiran real-time via WhatsApp ke nomor kontak wali murid.

