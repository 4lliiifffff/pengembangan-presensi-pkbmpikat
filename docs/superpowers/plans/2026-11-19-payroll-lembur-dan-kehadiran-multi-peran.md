# Payroll Lembur & Kehadiran Harian Multi-Peran Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun modul penggajian komprehensif yang mengintegrasikan Honor Kehadiran Harian Pegawai (Admin & Kepala Sekolah: Rp 25.000/hari hadir sah) serta Honor Lembur & Kegiatan Tambahan per Sesi Pertemuan (Rapat, Piket, Kepanitiaan, Dinas Luar) lintas 3 peran (Admin, Kepala Sekolah, dan Tutor), lengkap dengan slip gaji digital, rekap anggaran lembaga, dan sinkronisasi seluruh dokumen resmi sistem (SRS, ERD, UML, BPMN, Roadmap, Progress).

**Architecture:** Modul ini memperluas `PayrollService` eksisting menjadi mesin penggajian multi-peran. Presensi harian staf dari `presensi_karyawan` dikonversi menjadi honor kehadiran harian, sementara kegiatan rapat/lembur dikelola melalui tabel `kategori_lembur`, `kegiatan_lembur`, dan `presensi_lembur` berbasis flat per sesi pertemuan. Seluruh komponen bermuara pada periode penggajian bulanan (`payroll_periods` & `payroll_items`), mendukung alur verifikasi Admin -> persetujuan/penguncian Kepala Sekolah -> publikasi slip gaji digital.

**Tech Stack:** Laravel 12, PHP 8.5, MySQL / SQLite, DomPDF (Barryvdh), Blade, TailwindCSS / Custom CSS, Alpine.js, PHPUnit, Pint.

**Spec:** Dokumen Spesifikasi Kebutuhan Sistem & Analisis Bisnis PKBM Pikat (SRS Version 1.2.0, ERD Crow's Foot, BPMN 2.0 Swimlane, UML 2.5 Use Case).

## Global Constraints

- Standar Tarif Honor Kehadiran Harian Default: `Rp 25.000 / hari hadir sah` untuk Administrator dan Kepala Sekolah.
- Standar Tarif Lembur & Rapat: Dihitung **flat per sesi pertemuan/kegiatan** (bukan per jam), bersumber dari master `kategori_lembur` (misal: Rapat Dewan Guru Rp 50.000/sesi, Piket Khusus Rp 35.000/sesi).
- Tutor KBM: Tetap mempertahankan kalkulasi honor mengajar murid per sesi KBM (Reguler/ABK, Komunitas/DL, Flat Sesi SK) + tambahan komponen Honor Lembur/Rapat per sesi.
- Periode Penggajian Bersifat Immutability: Jika status periode sudah `locked` atau `published`, item payroll tidak boleh dimutasi tanpa catatan koreksi resmi.
- Zero Line Crossing & Standarisasi Diagram: Seluruh diagram BPMN, UML, dan ERD wajib mematuhi standar repositori di folder `docs/`.
- Pint Formatter: Jalankan `vendor/bin/pint --dirty --format agent` setelah setiap modifikasi file PHP.

## Review Focus

1. **Overlap & Double Claim:** Mencegah user mengklaim lebih dari 1 sesi lembur pada rentang waktu yang sama atau pada sesi rapat yang identik.
2. **Kesesuaian Presensi Harian Sah:** Memastikan hari presensi admin/kepsek yang berhak mendapat honor Rp 25.000 hanyalah hari dengan `status = 'hadir'` yang sah (bukan izin/sakit/alpha).
3. **Immutability Periode Terkunci:** Memastikan lembur yang disetujui pasca periode dikunci (`locked`) tidak menyusup ke bulan yang sudah ditutup, melainkan dialihkan ke periode berikutnya.
4. **Isolasi Akses Slip Gaji:** Memastikan Tutor hanya dapat melihat slip miliknya sendiri, Admin dapat melihat slip staf & tutor, dan Kepala Sekolah dapat memantau seluruh slip serta rekap anggaran lembaga.
5. **Format Cetak PDF Responsif & Rapi:** Memastikan template slip gaji PDF untuk Admin, Kepala Sekolah, dan Tutor tidak pecah dan terpotong di kertas A4 portrait.

---

### Task 1: Perancangan Skema Basis Data & Migrasi

**Files:**
- Create: `database/migrations/2026_11_19_120000_create_payroll_lembur_and_daily_honor_tables.php`
- Modify: `app/Models/User.php`
- Create: `app/Models/KategoriLembur.php`
- Create: `app/Models/KegiatanLembur.php`
- Create: `app/Models/PresensiLembur.php`
- Modify: `app/Models/PayrollItem.php`
- Test: `tests/Feature/PayrollLemburSchemaTest.php`

- [ ] **Step 1.1:** Tulis test skema database di `tests/Feature/PayrollLemburSchemaTest.php` untuk memverifikasi struktur tabel `kategori_lembur`, `kegiatan_lembur`, `presensi_lembur`, kolom `honor_harian` di `users`, dan relasi pada `payroll_items`.
- [ ] **Step 1.2:** Jalankan test untuk memastikan test gagal sebelum migrasi dibuat (`php artisan test --filter=PayrollLemburSchemaTest`).
- [ ] **Step 1.3:** Buat migrasi `database/migrations/2026_11_19_120000_create_payroll_lembur_and_daily_honor_tables.php`:
  - Tambah kolom `honor_harian` (decimal, default 25000.00) pada tabel `users`.
  - Buat tabel `kategori_lembur` (`id`, `kode_kategori`, `nama_kategori`, `nominal_default`, `keterangan`, `is_aktif`, timestamps).
  - Buat tabel `kegiatan_lembur` (`id`, `kategori_lembur_id`, `penyelenggara_id`, `judul_kegiatan`, `deskripsi`, `tgl_kegiatan`, `jam_mulai`, `jam_selesai`, `tipe_kegiatan` ['rapat', 'lembur_mandiri', 'piket', 'acara'], `nominal_per_sesi`, `status` ['draft', 'terjadwal', 'selesai', 'dibatalkan'], timestamps).
  - Buat tabel `presensi_lembur` (`id`, `kegiatan_lembur_id`, `user_id`, `tgl_presensi`, `jam_masuk`, `jam_keluar`, `nominal_honor_sesi`, `foto_bukti`, `catatan_kegiatan`, `status_verifikasi` ['menunggu', 'disetujui', 'ditolak'], `verifikator_id`, `diverifikasi_pada`, `catatan_verifikator`, timestamps).
  - Modifikasi tabel `payroll_items`: jadikan `tutor_id` nullable, tambah `user_id` (nullable foreignId), `jenis_item` enum ('kbm', 'kehadiran_harian', 'lembur_rapat'), `presensi_lembur_id` (nullable foreignId), dan `keterangan` (string).
- [ ] **Step 1.4:** Buat Model Eloquent:
  - `App\Models\KategoriLembur` (casts, relations, scopeAktif).
  - `App\Models\KegiatanLembur` (casts, relations: kategori, penyelenggara, presensis).
  - `App\Models\PresensiLembur` (casts, relations: kegiatan, user, verifikator).
  - Modifikasi `User.php` (relasi `presensiLemburs`, casts).
  - Modifikasi `PayrollItem.php` (relasi `user`, `presensiLembur`, casts).
- [ ] **Step 1.5:** Jalankan migrasi dan tes skema hingga sukses.
- [ ] **Step 1.6:** Format kode dengan Pint (`vendor/bin/pint --dirty --format agent`).

---

### Task 2: Service Layer & Engine Payroll Multi-Peran

**Files:**
- Create: `app/Services/LemburService.php`
- Modify: `app/Services/PayrollService.php`
- Test: `tests/Unit/LemburServiceTest.php`
- Test: `tests/Unit/PayrollMultiRoleEngineTest.php`

- [ ] **Step 2.1:** Tulis unit test `tests/Unit/LemburServiceTest.php` (kalkulasi sesi flat, validasi duplikasi rapat, workflow verifikasi setujui/tolak).
- [ ] **Step 2.2:** Tulis unit test `tests/Unit/PayrollMultiRoleEngineTest.php` (perhitungan total hari hadir admin/kepsek x Rp 25.000, penggabungan honor rapat per sesi tutor, pembentukan snapshot draf payroll multi-peran).
- [ ] **Step 2.3:** Implementasikan `app/Services/LemburService.php`:
  - `createKegiatanRapat(array $data, int $penyelenggaraId): KegiatanLembur`
  - `submitPengajuanLemburMandiri(User $user, array $data): PresensiLembur`
  - `checkInRapat(KegiatanLembur $kegiatan, User $user, ?string $fotoBukti = null): PresensiLembur`
  - `verifikasiPresensiLembur(PresensiLembur $presensi, string $status, int $verifikatorId, ?string $catatan = null): PresensiLembur`
  - `getApprovedLemburForUserInPeriod(int $userId, Carbon $startDate, Carbon $endDate): Collection`
- [ ] **Step 2.4:** Perbarui `app/Services/PayrollService.php`:
  - Tambahkan method `calculatePegawaiPayroll(User $user, int $bulan, int $tahun): array`:
    - Ambil rekapan kehadiran sah dari `presensi_karyawan` (`status = 'hadir'`).
    - Kalikan dengan `user->honor_harian` (default 25000).
    - Ambil seluruh presensi lembur/rapat yang telah disetujui di bulan tersebut.
    - Jumlahkan: `total_honor_bersih = honor_kehadiran + total_honor_lembur`.
  - Modifikasi `calculateTutorPayroll()`:
    - Di samping kalkulasi sesi KBM bimbingan murid eksisting, tambahkan kalkulasi honor lembur/rapat yang telah disetujui.
    - Sertakan rincian lembur pada kembalian array payroll tutor.
  - Perbarui `generateDraftPeriod()`:
    - Di samping tutor, lakukan iterasi untuk seluruh user dengan peran `admin` dan `kepala_sekolah`.
    - Simpan `PayrollItem` berjenis `'kehadiran_harian'` dan `'lembur_rapat'`.
  - Perbarui `generatePayrollSummary()` untuk menampilkan agregat anggaran: Total Honor KBM Tutor, Total Honor Kehadiran Pegawai, dan Total Honor Lembur/Rapat.
- [ ] **Step 2.5:** Jalankan pengujian unit (`php artisan test --filter=PayrollMultiRoleEngineTest`) hingga seluruh assertion hijau.
- [ ] **Step 2.6:** Format kode dengan Pint.

---

### Task 3: Modul Pengelolaan Lembur & Rapat (Admin & Kepala Sekolah)

**Files:**
- Create: `app/Http/Controllers/Admin/LemburController.php`
- Create: `resources/views/admin/lembur/index.blade.php`
- Create: `resources/views/admin/lembur/create_rapat.blade.php`
- Create: `resources/views/admin/lembur/kategori.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminLemburManagementTest.php`

- [ ] **Step 3.1:** Tulis feature test `tests/Feature/AdminLemburManagementTest.php` untuk aksi CRUD Kategori Lembur, Penjadwalan Rapat, dan Verifikasi Pengajuan Lembur.
- [ ] **Step 3.2:** Implementasikan `app/Http/Controllers/Admin/LemburController.php`:
  - `index()`: Rekap daftar kegiatan lembur, agenda rapat, dan pengajuan lembur pending.
  - `storeRapat()`: Form pembuatan agenda rapat bersama (pilih kategori, tanggal, jam, nominal flat per sesi, undang peran Tutor/Admin/Kepsek).
  - `kategoriIndex()` & `storeKategori()`: Manajemen master tarif per sesi lembur/rapat.
  - `verifikasi()`: Tindakan setujui/tolak klaim lembur mandiri.
- [ ] **Step 3.3:** Buat tampilan antarmuka Blade di `resources/views/admin/lembur/`:
  - Grid kartu statistik kegiatan lembur bulan ini.
  - Tabel agenda rapat & daftar peserta hadir.
  - Modal/Drawer verifikasi bukti foto kegiatan rapat/lembur.
  - Manajemen master tarif kegiatan.
- [ ] **Step 3.4:** Daftarkan rute administrasi di `routes/web.php` di bawah grup middleware role admin.
- [ ] **Step 3.5:** Jalankan feature test dan format dengan Pint.

---

### Task 4: Antarmuka Presensi & Pengajuan Lembur/Rapat untuk Tutor & Pegawai

**Files:**
- Create: `app/Http/Controllers/Tutor/TutorLemburController.php`
- Create: `resources/views/tutor/lembur.blade.php`
- Modify: `resources/views/tutor/dashboard.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/TutorLemburActionTest.php`

- [ ] **Step 4.1:** Tulis test `tests/Feature/TutorLemburActionTest.php` (Tutor melihat agenda rapat yang mengundangnya, Tutor melakukan check-in rapat, Tutor mengajukan lembur mandiri).
- [ ] **Step 4.2:** Implementasikan `app/Http/Controllers/Tutor/TutorLemburController.php`:
  - `index()`: Tampilkan daftar agenda rapat mendatang/berlangsung & riwayat lembur tutor.
  - `checkInRapat()`: Presensi kehadiran rapat dengan kamera/foto bukti.
  - `storePengajuan()`: Form pengajuan lembur/kegiatan luar KBM.
- [ ] **Step 4.3:** Buat view `resources/views/tutor/lembur.blade.php` yang responsif di mobile & desktop:
  - Tombol aksi cepat check-in rapat hari ini.
  - Kartu riwayat sesi lembur dan status persetujuannya (Disetujui / Menunggu / Ditolak).
- [ ] **Step 4.4:** Tambahkan navigasi menu "Lembur & Rapat" pada navbar / sidebar Tutor.
- [ ] **Step 4.5:** Jalankan feature test dan format dengan Pint.

---

### Task 5: Pembaruan Slip Gaji & Rekap Payroll Multi-Peran (Web & PDF)

**Files:**
- Modify: `app/Http/Controllers/Admin/PayrollController.php`
- Modify: `app/Http/Controllers/Kepsek/KepsekDashboardController.php`
- Modify: `app/Http/Controllers/Tutor/TutorPayrollController.php`
- Modify: `resources/views/admin/payroll/index.blade.php`
- Modify: `resources/views/admin/payroll/show.blade.php`
- Modify: `resources/views/admin/payroll/slip_pdf.blade.php`
- Create: `resources/views/admin/payroll/slip_pegawai_pdf.blade.php`
- Modify: `resources/views/tutor/payroll.blade.php`
- Test: `tests/Feature/PayrollMultiRoleSlipAndExportTest.php`

- [ ] **Step 5.1:** Tulis test `tests/Feature/PayrollMultiRoleSlipAndExportTest.php` memverifikasi tampilan slip gaji tutor (KBM + Lembur), slip gaji admin (Kehadiran Harian Rp 25.000 + Lembur), dan slip gaji kepala sekolah, serta ekspor PDF-nya.
- [ ] **Step 5.2:** Perbarui `resources/views/admin/payroll/index.blade.php`:
  - Tambahkan tab navigasi: **Rekapitulasi Anggaran Lembaga**, **Honor Tutor (KBM + Lembur)**, **Gaji/Honor Pegawai (Admin & Kepsek)**.
  - Tampilkan rincian hari hadir, honor harian, dan honor lembur pada tabel pegawai.
- [ ] **Step 5.3:** Perbarui `resources/views/admin/payroll/slip_pdf.blade.php` & Buat `slip_pegawai_pdf.blade.php`:
  - Slip Pegawai/Pimpinan: Bagian A (Rincian Hari Hadir Sah x Rp 25.000), Bagian B (Rincian Sesi Lembur & Rapat Disetujui), Bagian C (Total Bersih).
  - Slip Tutor: Bagian A (Rincian Sesi Mengajar KBM), Bagian B (Rincian Sesi Lembur & Rapat), Bagian C (Total Bersih).
- [ ] **Step 5.4:** Perbarui portal Tutor `resources/views/tutor/payroll.blade.php` agar menampilkan tab/seksi "Honor Kegiatan Lembur & Rapat" bersanding dengan "Honor Mengajar KBM".
- [ ] **Step 5.5:** Perbarui portal Kepala Sekolah (`kepsek.payroll.index`) agar Kepala Sekolah dapat meninjau draf payroll seluruh staf dan mengunduh slip honor pribadinya.
- [ ] **Step 5.6:** Jalankan seluruh pengujian regresi dan feature test.

---

### Task 6: Sinkronisasi Menyeluruh Dokumentasi Resmi Sistem (SRS, ERD, UML, BPMN, Roadmap, Progress)

**Files:**
- Modify: `docs/SRS/srs_sistem_informasi_presensi_pkbmpikat.md`
- Modify: `docs/erd_sistem_informasi_presensi_pkbmpikat.md`
- Modify: `docs/ERD/ERD Sistem Presensi PKBM Pikat.drawio`
- Modify: `docs/uml_usecase_diagram_dan_skenario_lengkap_sistem_presensi.md`
- Modify: `docs/BPMN/proses_bisnis_yang_diusulkan_bpmn.md`
- Modify: `docs/BPMN/Proses Bisnis yang Diusulkan.drawio`
- Modify: `docs/roadmap_pengembangan_sistem_presensi.md`
- Modify: `docs/progress_pengembangan_sistem_presensi.md`

- [ ] **Step 6.1:** Sinkronisasi **SRS** (`docs/SRS/srs_sistem_informasi_presensi_pkbmpikat.md`):
  - Naikkan versi dokumen ke **Version 1.2.0**.
  - Tambah baris riwayat revisi (Implementasi Modul Payroll Lembur, Rapat, & Honor Kehadiran Harian Multi-Peran).
  - Tambahkan klausul kebutuhan fungsional baru:
    - `REQ-F-PAY-05`: Perhitungan Honor Kehadiran Harian Staf/Pimpinan (Rp 25.000/hari hadir sah).
    - `REQ-F-PAY-06`: Manajemen Master Kategori & Tarif Flat Sesi Lembur/Rapat.
    - `REQ-F-PAY-07`: Penjadwalan Rapat Terpadu & Presensi Kehadiran Acara.
    - `REQ-F-PAY-08`: Pengajuan & Verifikasi Lembur Mandiri Lintas Peran.
    - `REQ-F-PAY-09`: Penerbitan Slip Gaji Digital Multi-Peran (Tutor, Admin, Kepala Sekolah).
- [ ] **Step 6.2:** Sinkronisasi **ERD** (`docs/erd_sistem_informasi_presensi_pkbmpikat.md` & `docs/ERD/ERD Sistem Presensi PKBM Pikat.drawio`):
  - Perbarui blok diagram Mermaid `erDiagram` dengan entitas `KATEGORI_LEMBUR`, `KEGIATAN_LEMBUR`, `PRESENSI_LEMBUR`, dan relasi ke `USERS` serta `PAYROLL_ITEMS`.
  - Perbarui tabel *Kamus Data Entitas* dan relasi integritas referensial.
  - Buka dan mutakhirkan berkas Draw.io `docs/ERD/ERD Sistem Presensi PKBM Pikat.drawio` sesuai aturan ketat *Zero Line Crossing*, ukuran proporsional entitas/belah ketupat kata kerja aktif berawalan *Me-*, dan tambahkan blok teks `Kamus Data:`.
- [ ] **Step 6.3:** Sinkronisasi **UML** (`docs/uml_usecase_diagram_dan_skenario_lengkap_sistem_presensi.md`):
  - Tambahkan use case baru:
    - `UC-25`: Mengelola Kategori & Tarif Lembur/Rapat.
    - `UC-26`: Menjadwalkan Rapat & Presensi Acara.
    - `UC-27`: Mengajukan Lembur Mandiri.
    - `UC-28`: Memverifikasi Klaim Lembur (Kepala Sekolah/Admin).
    - `UC-29`: Merekapitulasi Payroll Staf & Menerbitkan Slip Kehadiran/Lembur.
  - Perbarui diagram Mermaid Use Case dan tabel spesifikasi skenario.
- [ ] **Step 6.4:** Sinkronisasi **BPMN** (`docs/BPMN/proses_bisnis_yang_diusulkan_bpmn.md` & `docs/BPMN/Proses Bisnis yang Diusulkan.drawio`):
  - Tambahkan proses bisnis `PB-21: Pengelolaan Presensi Lembur, Rapat, & Integrasi Payroll Multi-Peran` dengan swimlane baku: *Super Admin*, *Kepala Sekolah*, *Tutor*, dan *Sistem Presensi*.
  - Pastikan mematuhi aturan baku: tepat satu End Event ("Selesai"), simbol jajar genjang untuk data input/output, tanpa tag `<br>`, dan jalur tertutup.
  - Tambahkan diagram halaman PB-21 pada berkas Draw.io `docs/BPMN/Proses Bisnis yang Diusulkan.drawio`.
- [ ] **Step 6.5:** Sinkronisasi **Roadmap & Progress** (`docs/roadmap_*.md` & `docs/progress_*.md`):
  - Catat penambahan Modul Payroll Lembur & Kehadiran Multi-Peran pada Fase 3 / Tahap Pembaruan Payroll Lanjutan.

---

### Task 7: Verifikasi Akhir, Pengujian Menyeluruh & Standardisasi Kode

**Files:**
- Run: `vendor/bin/pint --dirty --format agent`
- Run: `php artisan test --compact`

- [ ] **Step 7.1:** Jalankan seluruh rangkaian test suite (`php artisan test --compact`) dan pastikan 100% tests lulus tanpa regresi.
- [ ] **Step 7.2:** Jalankan Laravel Pint formatter pada seluruh file yang telah dimodifikasi (`vendor/bin/pint --dirty --format agent`).
- [ ] **Step 7.3:** Verifikasi kepatuhan terhadap seluruh aturan `AGENTS.md` dan konfirmasikan kesiapan kepada pengguna.
