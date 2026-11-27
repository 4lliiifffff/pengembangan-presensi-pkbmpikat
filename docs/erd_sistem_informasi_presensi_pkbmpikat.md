# PERANCANGAN BASIS DATA & ENTITY RELATIONSHIP DIAGRAM (ERD) TERPADU
## Sistem Informasi Presensi & Manajemen Pembelajaran PKBM Pikat

---

### 1. INFORMASI & METADATA DOKUMEN

- **Nama Sistem:** Sistem Informasi Presensi PKBM Pikat (Versi 2)
- **Modul / Lingkup:** Seluruh Basis Data Sistem Relasional (Autentikasi, Akademik, Presensi, Jadwal, Payroll Honor SK, & Izin)
- **Tipe Diagram:** Physical Data Model (PDM) & Logical Data Model (LDM)
- **Standar Notasi:** Crow's Foot Notation (Mermaid.js `erDiagram` UML/Relational Standard)
- **RDBMS Engine:** MySQL 8.0 (InnoDB Engine) / SQLite Terkompatibilitas
- **Arsitektur Framework:** Laravel 12 (PHP 8.5)
- **Status Dokumen:** **Resmi (Disetujui & Terimplementasi)**
- **Standarisasi Istilah:** Peserta ajar distandarisasi penuh menggunakan entitas **Murid**.

---

### 2. TUJUAN & RUANG LINGKUP PERANCANGAN

Dokumen ini menyajikan model arsitektur basis data relasional untuk platform Presensi PKBM Pikat. Desain ini ditujukan untuk:
1. **Memisahkan Kredensial & Profil (Pola User + Profile):** Menjamin keamanan autentikasi melalui satu tabel `users` tunggal dengan ekstensi peran 1:1 ke entitas `admin`, `tutor`, `kepala_sekolah`, `magang`, dan `murid`.
2. **Menjamin Integritas Histori Finansial SK & Akademik:** Menggunakan mekanisme *Restricted Foreign Keys* dan teknik *Snapshot Pricing* (`nominal_honor_snapshot`) agar perubahan tarif SK di masa depan tidak mendistorsi rekapitulasi penggajian masa lampau.
3. **Mendukung Validasi Multi-Modal Presensi:** Menyimpan log koordinat GPS presisi tinggi, indikator kepalsuan sinyal (`is_mocked` Fake GPS), akurasi radius geofence, bukti foto selfie, dan toleransi keterlambatan shift.
4. **Mencegah Anomali & Redundansi Data:** Memenuhi kaidah normalisasi relasional hingga **Third Normal Form (3NF)**.

---

### 3. TINGKATAN PEMODELAN DATA & TEORI RELASIONAL SISTEM

Perancangan basis data sistem presensi ini dibangun melalui tiga tingkatan abstraksi berurutan:

```mermaid
flowchart TD
    CDM["1. Conceptual Data Model (CDM)\n- Entitas Bisnis Utama (User, Tutor, Murid, Kelas, Tarif)\n- Relasi Semantik: 1:1 (Profil), 1:N (Rombel), M:N (KBM Mengajar)\n- Bebas dari Tipe Data & Detail Teknis RDBMS"]
    LDM["2. Logical Data Model (LDM)\n- Dekomposisi M:N via Entitas Asosiatif (presensi & jadwal_sesi)\n- Pemindahan Atribut Transaksi ke Tabel Pivot\n- Penetapan Primary Key (PK), Foreign Key (FK), & Unique (UK)\n- Uji Normalisasi 1NF, 2NF, 3NF & Nullability Kolom"]
    PDM["3. Physical Data Model (PDM)\n- Tipe Data Fisik MySQL 8.0 InnoDB (BIGINT, DATETIME, DECIMAL)\n- Referential Integrity Constraints: CASCADE, RESTRICT, SET NULL\n- Indeks Komposit untuk Kueri Filter Frekuensi Tinggi\n- Kolom Audit: created_at, updated_at, deleted_at (Soft Deletes)"]

    CDM --> LDM --> PDM
```

---

#### 3.1. Konsep Entitas & Atribut pada Sistem Ini

1. **Klasifikasi Entitas**:
   - **Entitas Kuat (*Strong Entity*)**: `users`, `murid`, `kategori_tutorial`, `lokasi_presensi`, `jenjang_paket`. Memiliki Primary Key (`id`) mandiri dan keberadaannya tidak bergantung pada entitas lain.
   - **Entitas Lemah (*Weak Entity*)**: `push_subscriptions`. Eksistensinya bergantung penuh pada entitas `users` (*identifying relationship* dengan aksi `CASCADE on delete`).
   - **Entitas Asosiatif (*Associative Entity*)**: `presensi` dan `jadwal_sesi`. Menjembatani relasi Banyak-ke-Banyak (*M:N*) antara `tutor` dan `murid`, sekaligus mengikat relasi terner dengan `kategori_tutorial` dan `lokasi_presensi`.

2. **Karakteristik & Penanganan Atribut**:
   - **Atribut Sederhana / Atomik**: `tgl_presensi`, `jam_mulai`, `radius_meter`, `status`.
   - **Atribut Komposit (*Composite Attribute*)**: Informasi lokasi dan pengguna dipecah menjadi atribut atomik (`nama_lengkap`, `alamat`, `latitude`, `longitude`).
   - **Atribut Bernilai Banyak (*Multi-Valued Attribute*)**: Pola hari mengajar (misal: "Senin, Rabu, Jumat") **dilarang keras** disimpan dalam satu string teks koma. Atribut ini dinormalisasi ke entitas anak tersendiri: `jadwal_rutin` dengan satu baris per hari.
   - **Atribut Turunan (*Derived / Calculated Attribute*)**:
     - *Dihitung Dinamis*: Durasi sesi dihitung otomatis dari selisih `jam_selesai - jam_mulai` via Accessor model tanpa disimpan redundan.
     - *Pengecualian Terkendali (Snapshot Finansial)*: Kolom `nominal_honor_snapshot` pada `presensi` menyalin `nominal_honor` dari `kategori_tutorial` pada detik transaksi clock-in. Ini menjamin rekap payroll masa lampau tidak berubah saat tarif SK diubah di masa depan.

---

#### 3.2. Derajat Kardinalitas & Modalitas Relasi Sistem

```mermaid
flowchart LR
    subgraph S_1_1 [" 1. Derajat 1:1 (One-to-One) "]
        U1["users"] -- "||--o|" --> T1["tutor\n(FK: user_id [UK])"]
    end

    subgraph S_1_N [" 2. Derajat 1:N (One-to-Many) "]
        K2["kelas"] -- "||--o{" --> M2["murid\n(FK: kelas_id)"]
    end

    subgraph S_M_N [" 3. Derajat M:N (Many-to-Many via Pivot) "]
        T3["tutor"] -- "||--o{" --> P3["presensi\n(Entitas Asosiatif)\nFK: tutor_id, murid_id\n+ Atribut Transaksi"]
        M3["murid"] -- "||--o{" --> P3
    end
```

1. **Derajat One-to-One (1:1)**:
   - **Kasus**: Satu akun `users` memiliki tepat satu profil peran (`admin`, `tutor`, `kepala_sekolah`, `magang`).
   - **Modalitas**: *Mandatory-to-Optional* (`||--o|`). Akun `users` wajib ada (`||`), sedangkan profil `tutor` opsional (`o|`) karena akun tersebut bisa berperan lain.
   - **Aturan FK**: Kolom `user_id` diletakkan di tabel profil anak dan **WAJIB DIBERI CONSTRAINT UNIQUE (`UK`)** agar tidak ada duplikasi profil untuk satu akun login yang sama.

2. **Derajat One-to-Many (1:N)**:
   - **Kasus**: Satu rombel `kelas` menampung banyak `murid`. Satu master `kategori_tutorial` digunakan oleh banyak rekaman `presensi`. Satu titik `lokasi_presensi` digunakan oleh banyak sesi presensi.
   - **Modalitas**: *Mandatory-to-Optional Many* (`||--o{`). Entitas induk wajib ada (`||`), sedangkan entitas anak boleh 0 atau banyak (`o{`).
   - **Aturan FK**: **Foreign Key SELALU berada di sisi "Many" (tabel anak)**: `murid.kelas_id`, `presensi.tutor_id`, `presensi.kategori_tutorial_id`.

3. **Derajat Many-to-Many (M:N / N:M)**:
   - **Kasus Bisnis Konseptual**: Satu `tutor` mengajar banyak `murid`, dan satu `murid` dapat dibimbing oleh banyak `tutor` (untuk mata pelajaran atau bidang vokasi berbeda).
   - **Kendala Relasional**: RDBMS tidak dapat menyimpan relasi M:N secara langsung tanpa melanggar 1NF.
   - **Solusi Dekomposisi**: Relasi M:N dipecah menjadi dua relasi 1:N melalui entitas asosiatif `presensi` dan `jadwal_sesi`.
   - **Atribut Relasi**: Atribut transaksi (`tgl_presensi`, `jam_mulai`, `jam_selesai`, `foto_mulai`, `nominal_honor_snapshot`, `is_mocked`) diletakkan langsung di dalam tabel pivot `presensi`.

---

---

### 4. DIAGRAM ERD LENGKAP (PHYSICAL DATA MODEL)

Diagram ERD di bawah ini memodelkan seluruh tabel dan relasi relasional sistem menggunakan notasi **Crow's Foot**:

```mermaid
erDiagram
    direction TB

    %% =========================================================================
    %% RELASI DOMAIN 1: AUTENTIKASI AKUN & SPESIALISASI PERAN (ISA)
    %% =========================================================================
    users ||--o| admin : "memiliki_profil"
    users ||--o| kepala_sekolah : "memiliki_profil"
    users ||--o| tutor : "memiliki_profil"
    users ||--o| murid : "memiliki_akun_login"
    users ||--o| magang : "memiliki_profil"
    users ||--o{ push_subscriptions : "mendaftarkan_device"

    %% =========================================================================
    %% RELASI DOMAIN 2: TATA KELOLA & MASTER OLEH SUPER ADMIN
    %% =========================================================================
    admin ||--o{ users : "mengelola_akun_pengguna"
    admin ||--o{ pengaturan_presensi : "mengonfigurasi_kebijakan"
    admin ||--o{ lokasi_presensi : "menetapkan_titik_geofence"
    admin ||--o{ kategori_tutorial : "menetapkan_skema_sk"
    admin ||--o{ jadwal_kerja : "mengatur_master_shift"
    admin ||--o{ jenjang_paket : "mengelola_jenjang"
    admin ||--o{ kelas : "mengorganisasi_rombel"
    admin ||--o{ presensi_karyawan : "mencatat_presensi_pegawai"
    admin ||--o{ jadwal_kerja_karyawan : "menetapkan_jadwal_harian"
    users ||--o{ jadwal_kerja_karyawan : "menerima_penugasan_moda"
    jadwal_kerja ||--o{ jadwal_kerja_karyawan : "mengaitkan_shift"

    %% =========================================================================
    %% RELASI DOMAIN 3: PENGAWASAN, VERIFIKASI, & PRESENSI KEPALA SEKOLAH
    %% =========================================================================
    kepala_sekolah ||--o{ presensi_karyawan : "mencatat_presensi_pimpinan"
    kepala_sekolah ||--o{ pengajuan_lupa_lapor : "memverifikasi_lupa_lapor"
    kepala_sekolah ||--o{ pengajuan_izin_sakit : "memvalidasi_izin_sakit"

    %% =========================================================================
    %% RELASI DOMAIN 4: OPERASIONAL & PRESENSI SHIFT MAHASISWA MAGANG (PKL)
    %% =========================================================================
    magang ||--o{ presensi_karyawan : "mencatat_presensi_magang"
    magang ||--o{ jadwal_kerja : "mengikuti_shift_pkl"
    lokasi_presensi ||--o{ magang : "memvalidasi_radius_magang"

    %% =========================================================================
    %% RELASI DOMAIN 5: STRUKTUR AKADEMIK & ROMBONGAN BELAJAR MURID
    %% =========================================================================
    jenjang_paket ||--o{ kelas : "mengelompokkan"
    kelas ||--o{ murid : "memiliki_anggota"
    tutor ||--o{ murid : "sebagai_wali_tutor"

    %% =========================================================================
    %% RELASI DOMAIN 6: OPERASIONAL MASTER TARIF SK, SHIFT, & GEOFENCE
    %% =========================================================================
    kategori_tutorial ||--o{ presensi : "menentukan_tarif_sk"
    kategori_tutorial ||--o{ jadwal_kerja : "menentukan_jam_shift"
    kategori_tutorial ||--o{ jadwal_rutin : "basis_skema_sk"
    kategori_tutorial ||--o{ jadwal_sesi : "basis_skema_sk"

    lokasi_presensi ||--o{ presensi : "geofence_kbm_tutor"
    lokasi_presensi ||--o{ presensi_karyawan : "geofence_kantor"
    lokasi_presensi ||--o{ presensi_mandiri_murid : "geofence_kehadiran_murid"
    lokasi_presensi ||--o{ jadwal_rutin : "lokasi_rutin_kbm"
    lokasi_presensi ||--o{ jadwal_sesi : "lokasi_sesi_kbm"

    jadwal_kerja ||--o{ presensi : "mengikuti_shift"
    jadwal_kerja ||--o{ presensi_karyawan : "mengikuti_shift"
    jadwal_kerja ||--o{ jadwal_rutin : "pola_shift"
    jadwal_kerja ||--o{ jadwal_sesi : "pola_shift"

    %% =========================================================================
    %% RELASI DOMAIN 7: PENJADWALAN & PELAKSANAAN KBM (TUTOR & MURID)
    %% =========================================================================
    tutor ||--o{ jadwal_rutin : "mengampu_mingguan"
    murid ||--o{ jadwal_rutin : "menerima_mingguan"

    jadwal_rutin ||--o{ jadwal_sesi : "menghasilkan_sesi"
    tutor ||--o{ jadwal_sesi : "mengampu_sesi"
    murid ||--o{ jadwal_sesi : "menghadiri_sesi"

    tutor ||--o{ presensi : "mencatat_kehadiran_kbm"
    murid ||--o{ presensi : "menghadiri_kbm"
    jadwal_sesi ||--o| presensi : "direalisasikan_oleh"

    murid ||--o{ presensi_mandiri_murid : "mencatat_absensi_harian"

    %% =========================================================================
    %% RELASI DOMAIN 8: PERIZINAN & RETROAKTIF
    %% =========================================================================
    tutor ||--o{ pengajuan_lupa_lapor : "mengajukan_susulan"
    murid ||--o{ pengajuan_lupa_lapor : "sebagai_subjek"
    tutor ||--o{ pengajuan_izin_sakit : "mengajukan_cuti_sakit"

    %% =========================================================================
    %% RELASI DOMAIN 9: MODUL LEMBUR, RAPAT DINAS & PAYROLL MULTI-PERAN
    %% =========================================================================
    admin ||--o{ kategori_lembur : "mengelola_kategori_lembur"
    kategori_lembur ||--o{ kegiatan_lembur : "mengklasifikasikan"
    users ||--o{ kegiatan_lembur : "menyelenggarakan_rapat"
    kegiatan_lembur ||--o{ presensi_lembur : "mencatat_kehadiran_rapat"
    users ||--o{ presensi_lembur : "melakukan_presensi_lembur"
    users ||--o{ presensi_lembur : "memverifikasi_lembur"
    payroll_periods ||--o{ payroll_items : "memiliki_snapshot_item"
    users ||--o{ payroll_items : "menerima_rincian_honor"
    presensi_lembur ||--o{ payroll_items : "dibukukan_ke_payroll"

    %% =========================================================================
    %% DEFINISI ENTITAS FISIK
    %% =========================================================================

    users {
        bigint id PK
        bigint simpikat_id "ID Akun SIMPIKAT (Nullable, Indexed)"
        string username UK "Username Login Unik (Nullable)"
        string nik UK "Nomor Induk Karyawan / Identitas Unik"
        string nama_lengkap "Nama Lengkap Pengguna"
        string email UK "Email Akun Login"
        string password "Hashed Password"
        string role "admin | tutor | kepala_sekolah | murid | magang"
        decimal honor_harian "Honor Harian Kehadiran Sah (Rp 25.000 Default)"
        string no_hp "Nomor WhatsApp Kontak"
        string foto "Path Berkas Foto Profil"
        boolean is_active "Status Akun Aktif (1=Aktif, 0=Nonaktif)"
        timestamp email_verified_at "Nullable"
        timestamp created_at
        timestamp updated_at
    }

    admin {
        bigint id PK
        bigint user_id FK,UK "Relasi 1:1 ke users"
        string nik UK "Nomor Induk Pegawai"
        string nama_lengkap "Nama Lengkap Administrator"
        string email "Email Kontak"
        string no_hp "Nomor WhatsApp"
        string foto "Path Berkas Foto Profil"
        timestamp created_at
        timestamp updated_at
    }

    tutor {
        bigint id PK
        bigint user_id FK,UK "Relasi 1:1 ke users"
        string nik UK "Nomor Induk Tutor"
        string nama_lengkap "Nama Lengkap Tutor"
        string jabatan "Jabatan / Bidang Pengajaran"
        string email "Email Tutor"
        text alamat "Alamat Domisili"
        string no_hp "Nomor WhatsApp Aktif"
        string foto "Path Foto Profil"
        timestamp created_at
        timestamp updated_at
    }

    kepala_sekolah {
        bigint id PK
        bigint user_id FK,UK "Relasi 1:1 ke users"
        string nik UK "Nomor Induk Kepala Sekolah"
        string nama_lengkap "Nama Lengkap Kepala Sekolah"
        string email "Email Resmi"
        string no_hp "Nomor WhatsApp"
        string foto "Path Foto Profil"
        timestamp created_at
        timestamp updated_at
    }

    magang {
        bigint id PK
        bigint user_id FK,UK "Relasi 1:1 ke users"
        string nim_nisn "Nomor Induk Mahasiswa / Pelajar PKL"
        string nama_lengkap "Nama Lengkap Mahasiswa Magang"
        string asal_instansi "Universitas / SMK Asal"
        string jurusan "Bidang / Fakultas"
        string jurusan_prodi "Program Studi Spesifik"
        string pembimbing_lapangan "Nama Pembimbing Eksternal"
        date tgl_mulai "Tanggal Mulai Magang"
        date tgl_selesai "Tanggal Berakhir Magang"
        string status "aktif | selesai | drop_out"
        string no_hp "Nomor Kontak"
        text alamat "Alamat Domisili"
        string foto "Path Foto Profil"
        timestamp created_at
        timestamp updated_at
    }

    push_subscriptions {
        bigint id PK
        bigint user_id FK "Relasi ke users (CASCADE)"
        text endpoint "W3C Web Push Gateway URL"
        string public_key "ECDH Public Key Client"
        string auth_token "Auth Secret Token Client"
        timestamp created_at
        timestamp updated_at
    }

    jenjang_paket {
        bigint id PK
        string kode UK "paket_a | paket_b | paket_c | vokasi"
        string nama_jenjang "Paket A (Setara SD), dsb."
        text keterangan "Deskripsi Kurikulum"
        timestamp created_at
        timestamp updated_at
    }

    kelas {
        bigint id PK
        bigint jenjang_paket_id FK "Relasi ke jenjang_paket (RESTRICT)"
        string nama_kelas "Nama Rombongan Belajar"
        string tingkat "Tingkatan Kelas: 1-12 / Nullable"
        text keterangan "Catatan Tambahan"
        timestamp created_at
        timestamp updated_at
    }

    murid {
        bigint id PK
        bigint user_id FK,UK "Akun Login Murid (Nullable)"
        bigint kelas_id FK "Rombel Kelas (RESTRICT)"
        bigint tutor_id FK "Tutor Pendamping Utama (Nullable)"
        string no_absen "Nomor Urut Presensi Kelas"
        string nis "Nomor Induk Siswa (Nullable)"
        string nisn UK "Nomor Induk Siswa Nasional (Nullable)"
        string nik "Nomor Induk Kependudukan KTP 16 Digit (Nullable)"
        string nama_murid "Nama Lengkap Peserta Ajar"
        boolean is_abk "Indikator Kebutuhan Khusus"
        string status_murid "aktif | alumni | cuti | nonaktif"
        string no_hp "Nomor HP Murid / Kontak Wali"
        string nama_wali "Nama Orang Tua / Wali"
        timestamp deleted_at "Soft Deletes"
        timestamp created_at
        timestamp updated_at
    }

    kategori_tutorial {
        bigint id PK
        string nama_kategori "Nama Sesi SK (Mandiri, ABK, dll)"
        string jenis_layanan "komunitas | dl | lainnya"
        decimal durasi_jam "Durasi Default Sesi (misal: 1.5, 2.0)"
        boolean is_abk "Tarif Khusus Murid ABK"
        boolean is_gabungan "Indikator Pembelajaran Gabungan"
        boolean is_flat_pertemuan "Indikator Tarif Flat per Pertemuan (Tidak Dikali Murid)"
        decimal nominal_honor "Nominal Honor SK per Sesi (Rp)"
        boolean is_aktif "Status Penawaran Tarif"
        int urutan "Urutan Tampilan Form"
        timestamp created_at
        timestamp updated_at
    }

    lokasi_presensi {
        bigint id PK
        string nama_lokasi "Gedung PKBM Pikat / Titik Komunitas"
        text alamat "Alamat Fisik Lengkap"
        string tipe "sekolah | yayasan | mitra | privat"
        decimal latitude "Garis Lintang GPS"
        decimal longitude "Garis Bujur GPS"
        int radius_meter "Radius Toleransi Geofencing"
        boolean is_active "Status Titik Presensi Aktif"
        text keterangan "Catatan Lokasi"
        timestamp created_at
        timestamp updated_at
    }

    jadwal_kerja {
        bigint id PK
        bigint kategori_tutorial_id FK "Relasi ke kategori_tutorial (Nullable)"
        string nama_shift "Nama Shift Kerja / KBM"
        string kode_shift UK "Kode Unik Shift"
        string jenis_shift "kbm | operasional_kantor | magang"
        time jam_masuk "Jam Standar Masuk"
        time jam_pulang "Jam Standar Pulang"
        decimal durasi_jam "Durasi Kerja Shift"
        int earliest_minutes "Menit Paling Awal Boleh Clock-In"
        int tolerance_minutes "Toleransi Keterlambatan (Menit)"
        boolean is_aktif "Status Shift Aktif"
        int urutan "Urutan Shift"
        text keterangan "Keterangan Jam Kerja"
        timestamp created_at
        timestamp updated_at
    }

    jadwal_rutin {
        bigint id PK
        bigint murid_id FK "Murid Sasaran (RESTRICT)"
        bigint tutor_id FK "Tutor Pengampu (RESTRICT)"
        bigint kategori_tutorial_id FK "Kategori Tutorial SK"
        bigint jadwal_kerja_id FK "Relasi ke jadwal_kerja (Nullable)"
        bigint lokasi_presensi_id FK "Titik Lokasi (Nullable)"
        string hari "senin | selasa | rabu | kamis | jumat | sabtu | minggu"
        time jam_masuk "Rencana Jam Masuk"
        time jam_pulang "Rencana Jam Pulang"
        decimal durasi_jam "Durasi Sesi KBM"
        boolean is_active "Status Pola Aktif"
        date berlaku_mulai "Awal Berlakunya Pola"
        date berlaku_sampai "Akhir Berlakunya Pola (Nullable)"
        text keterangan "Catatan Sesi Rutin"
        timestamp created_at
        timestamp updated_at
    }

    jadwal_sesi {
        bigint id PK
        bigint jadwal_rutin_id FK "Sumber Pola Rutin (Nullable)"
        bigint tutor_id FK "Tutor Pelaksana"
        bigint murid_id FK "Murid Pelaksana"
        bigint kategori_tutorial_id FK "Kategori Tutorial SK"
        bigint jadwal_kerja_id FK "Shift Terkait (Nullable)"
        bigint lokasi_presensi_id FK "Lokasi Terkait (Nullable)"
        date tanggal_rencana "Tanggal Pelaksanaan KBM"
        time jam_masuk_rencana "Jam Mulai Rencana"
        time jam_pulang_rencana "Jam Selesai Rencana"
        decimal durasi_jam "Durasi Sesi Jam"
        string jenis_sesi "rutin | pengganti | insidental"
        date tanggal_asli "Tanggal Asal (Jika Reschedule)"
        text alasan_penggantian "Alasan Reschedule"
        string status "terjadwal | selesai | reschedule | dibatalkan"
        bigint presensi_id FK "Tautan ke presensi Tutor (Nullable)"
        bigint presensi_murid_id FK "Tautan ke presensi Murid (Nullable)"
        string status_kehadiran_murid "hadir | izin | sakit | alpha | belum_presensi"
        text catatan "Catatan Sesi"
        timestamp created_at
        timestamp updated_at
    }

    jadwal {
        bigint id PK
        bigint tutor_id FK "Tutor Pengampu"
        bigint murid_id FK "Murid Sasaran"
        bigint lokasi_presensi_id FK "Lokasi KBM (Nullable)"
        date tanggal "Tanggal Pelaksanaan"
        time jam_mulai "Jam Mulai"
        time jam_selesai "Jam Selesai"
        string status "terjadwal | selesai | dibatalkan"
        text agenda "Materi / Topik Belajar"
        timestamp created_at
        timestamp updated_at
    }

    presensi {
        bigint id PK
        bigint tutor_id FK "Tutor Mengajar"
        bigint murid_id FK "Murid yang Diajar"
        bigint lokasi_presensi_id FK "Titik Geofence (Nullable)"
        bigint kategori_tutorial_id FK "Kategori Tutorial SK"
        bigint jadwal_kerja_id FK "Shift SK Terkait (Nullable)"
        bigint jadwal_sesi_id FK "Sesi Rencana Terkait (Nullable)"
        string kode_pertemuan "Kode Unik Pengelompokan Pertemuan Multi-Murid (Nullable)"
        string moda_pembelajaran "sekolah | kunjungan_rumah | online"
        string link_daring "Link Zoom / GMeet jika Online"
        decimal durasi_pilihan "Durasi Sesi Mengajar (Jam)"
        decimal nominal_honor_snapshot "Snapshot Tarif Honor SK saat Clock-In"
        boolean is_flat_pertemuan_snapshot "Snapshot Status Tarif Flat Pertemuan saat Clock-In"
        date tgl_presensi "Tanggal Sesi Berlangsung"
        time jam_mulai "Jam Mulai Mengajar (Clock-In)"
        time jam_selesai "Jam Selesai Mengajar (Clock-Out, Nullable)"
        string foto_mulai "Path Bukti Kamera Masuk"
        string foto_selesai "Path Bukti Kamera Pulang (Nullable)"
        string lokasi_mulai "Koordinat GPS Masuk (Lat, Lng)"
        string lokasi_selesai "Koordinat GPS Pulang (Lat, Lng)"
        decimal lokasi_akurasi "Radius Akurasi GPS (Meter)"
        boolean is_mocked "Deteksi Fake GPS / Mock Location"
        string status "hadir | izin | alpha"
        string shift_nama "Nama Shift Terpilih"
        string status_kehadiran "tepat_waktu | terlambat | lebih_awal"
        int menit_keterlambatan "Selisih Keterlambatan (Menit)"
        timestamp created_at
        timestamp updated_at
    }

    presensi_karyawan {
        bigint id PK
        bigint user_id FK "Akun Staf / Magang / Admin / Kepsek"
        bigint lokasi_presensi_id FK "Lokasi Geofence (Nullable)"
        bigint jadwal_kerja_id FK "Shift Kantor (Nullable)"
        date tgl_presensi "Tanggal Kerja"
        time jam_masuk "Jam Masuk Kantor"
        time jam_pulang "Jam Pulang Kantor (Nullable)"
        string foto_mulai "Path Bukti Foto Masuk"
        string foto_selesai "Path Bukti Foto Pulang (Nullable)"
        string lokasi_mulai "Koordinat GPS Masuk"
        string lokasi_selesai "Koordinat GPS Pulang"
        decimal lokasi_akurasi "Akurasi Sinyal GPS (Meter)"
        boolean is_mocked "Deteksi Fake GPS"
        string status "hadir | izin | sakit | alpha"
        boolean is_wfh "Status Presensi WFH (Bebas Radius)"
        string catatan_wfh "Salinan Catatan Tugas WFH"
        string status_kehadiran "tepat_waktu | terlambat | lebih_awal"
        int menit_keterlambatan "Menit Keterlambatan"
        timestamp created_at
        timestamp updated_at
    }

    jadwal_kerja_karyawan {
        bigint id PK
        bigint user_id FK "Relasi ke users (CASCADE)"
        date tanggal "Tanggal Penugasan Kerja"
        string moda_kerja "wfo | wfh"
        bigint jadwal_kerja_id FK "Shift Terkait (Nullable)"
        string keterangan "Catatan Tugas WFH / Alasan"
        bigint created_by FK "Admin yang Menetapkan"
        timestamp created_at
        timestamp updated_at
    }

    presensi_mandiri_murid {
        bigint id PK
        bigint murid_id FK "Murid Bersangkutan"
        bigint lokasi_presensi_id FK "Lokasi Geofence (Nullable)"
        date tgl_presensi "Tanggal Presensi Mandiri"
        time jam_masuk "Jam Masuk Murid"
        time jam_pulang "Jam Pulang Murid (Nullable)"
        string foto_masuk "Path Foto Selfie Masuk"
        string foto_pulang "Path Foto Selfie Pulang (Nullable)"
        string lokasi_masuk "Koordinat GPS Masuk"
        string lokasi_pulang "Koordinat GPS Pulang"
        decimal lokasi_akurasi "Akurasi GPS (Meter)"
        boolean is_mocked "Deteksi Fake GPS"
        string status "hadir | izin | sakit | alpha"
        string status_kehadiran "tepat_waktu | terlambat | lebih_awal"
        int menit_keterlambatan "Menit Keterlambatan"
        timestamp created_at
        timestamp updated_at
    }

    pengajuan_lupa_lapor {
        bigint id PK
        bigint tutor_id FK "Tutor Pengaju"
        bigint murid_id FK "Murid Sasaran"
        date tanggal "Tanggal Sesi Retroaktif"
        time jam_mulai "Waktu Mulai Retroaktif"
        time jam_selesai "Waktu Selesai Retroaktif"
        text alasan "Alasan Terlambat Lapor"
        string status "pending | disetujui | ditolak"
        text catatan_kepsek "Catatan Verifikasi Eksekutif"
        timestamp created_at
        timestamp updated_at
    }

    pengajuan_izin_sakit {
        bigint id PK
        bigint tutor_id FK "Tutor Pemohon"
        bigint disetujui_oleh FK "User Verifikator (Kepsek/Admin, Nullable)"
        string jenis "izin | sakit"
        date tgl_mulai "Tanggal Mulai Izin/Sakit"
        date tgl_selesai "Tanggal Selesai Izin/Sakit"
        text alasan "Penjelasan Alasan"
        string dokumen_surat "Path Berkas Surat Keterangan Dokter/Surat Izin"
        string status "pending | disetujui | ditolak"
        text catatan_verifikasi "Catatan dari Verifikator"
        timestamp created_at
        timestamp updated_at
    }

    pengaturan_presensi {
        bigint id PK
        smallint earliest_minutes "Batas Buka Absen Masuk (Menit)"
        smallint tolerance_minutes "Toleransi Keterlambatan Masuk (Menit)"
        smallint early_checkout_minutes "Batas Buka Pulang Sebelum Jam Selesai (Menit)"
        smallint min_duration_minutes "Durasi Minimal Kehadiran/Mengajar (Menit)"
        boolean strict_schedule_gating "Kunci Presensi Mandiri Murid Sesuai Jadwal"
        text keterangan "Catatan Kebijakan"
        bigint updated_by FK "User Admin Terakhir Memperbarui (Nullable)"
        timestamp created_at
        timestamp updated_at
    }

    kategori_lembur {
        bigint id PK
        string kode_kategori UK "Kode Unik (e.g., rapat_dinas, lembur_adm)"
        string nama_kategori "Nama Kategori Kegiatan Lembur"
        decimal nominal_default "Nominal Honor Default per Sesi"
        text keterangan "Uraian / Keterangan Kategori (Nullable)"
        boolean is_aktif "Status Keaktifan (1=Aktif)"
        timestamp created_at
        timestamp updated_at
    }

    kegiatan_lembur {
        bigint id PK
        bigint kategori_lembur_id FK "Relasi ke kategori_lembur (CASCADE)"
        bigint penyelenggara_id FK "User Penyelenggara Rapat (Admin/Kepsek)"
        string judul_kegiatan "Nama / Judul Kegiatan Rapat"
        text deskripsi "Catatan Agenda Rapat (Nullable)"
        date tgl_kegiatan "Tanggal Pelaksanaan Rapat"
        time jam_mulai "Waktu Mulai (Nullable)"
        time jam_selesai "Estimasi Waktu Selesai (Nullable)"
        string tipe_kegiatan "rapat | lembur_mandiri | piket | acara"
        decimal nominal_per_sesi "Nominal Honor Sesi Terkunci"
        string status "draft | terjadwal | selesai | dibatalkan"
        timestamp created_at
        timestamp updated_at
    }

    presensi_lembur {
        bigint id PK
        bigint kegiatan_lembur_id FK "Kegiatan Terjadwal (Nullable, SET NULL, Unique dg user_id)"
        bigint user_id FK "User yang Hadir Lembur (CASCADE, Unique dg kegiatan_lembur_id)"
        date tgl_presensi "Tanggal Presensi Lembur"
        time jam_masuk "Jam Masuk / Check-in (Nullable)"
        time jam_keluar "Jam Selesai (Nullable)"
        decimal nominal_honor_sesi "Honor Sesi Terkunci"
        string foto_bukti "Path Berkas Foto Bukti (Nullable)"
        text catatan_kegiatan "Uraian Tugas Lembur (Nullable)"
        string status_verifikasi "menunggu | disetujui | ditolak"
        bigint verifikator_id FK "Pimpinan Penyetuju (Nullable, SET NULL)"
        timestamp diverifikasi_pada "Waktu Verifikasi (Nullable)"
        text catatan_verifikator "Catatan / Alasan Verifikator (Nullable)"
        timestamp created_at
        timestamp updated_at
    }

    payroll_periods {
        bigint id PK
        string periode_bulan UK "Format YYYY-MM (e.g. 2026-11)"
        enum status "draft | review | terverifikasi | locked | published"
        bigint dibuat_oleh FK "User Pembuat Draft (Nullable, SET NULL)"
        bigint diverifikasi_oleh FK "User Verifikator (Nullable, SET NULL)"
        timestamp diverifikasi_pada "Timestamp Verifikasi (Nullable)"
        bigint dikunci_oleh FK "Kepala Sekolah Penyetuju (Nullable, SET NULL)"
        timestamp dikunci_pada "Timestamp Penguncian (Nullable)"
        bigint dipublikasi_oleh FK "User Penerbit Slip (Nullable, SET NULL)"
        timestamp dipublikasi_pada "Timestamp Publikasi (Nullable)"
        json snapshot "Ringkasan Snapshot Periode (Nullable)"
        timestamp created_at
        timestamp updated_at
    }

    payroll_items {
        bigint id PK
        bigint period_id FK "Relasi ke payroll_periods (CASCADE)"
        bigint user_id FK "Relasi ke users (Admin/Kepsek/Tutor, Nullable, SET NULL)"
        string jenis_item "kbm | kehadiran_harian | lembur_rapat"
        bigint tutor_id FK "Relasi ke tutor (Nullable, CASCADE)"
        bigint murid_id FK "Relasi ke murid (Nullable, SET NULL)"
        bigint presensi_lembur_id FK "Relasi ke presensi_lembur (Nullable, SET NULL)"
        string kode_pertemuan "Kode Pertemuan Sesi Gabungan/Flat (Nullable)"
        date tgl_presensi "Tanggal Transaksi Presensi (Nullable)"
        string kategori "Kategori Tutorial / Kegiatan (Nullable)"
        int jumlah_sesi "Jumlah Sesi / Hari Hadir"
        decimal total_jam "Total Jam Efektif"
        decimal tarif "Tarif SK / Honor Harian"
        decimal nominal "Subtotal Nominal Finansial"
        string keterangan "Uraian Snapshot Tambahan (Nullable)"
        json snapshot "Audit Snapshot Data Asli (Nullable)"
        timestamp created_at
        timestamp updated_at
    }
```

---

### 5. KAMUS DATA ENTITAS (*ENTITY DATA DICTIONARY*)

#### 5.1. Entitas Autentikasi & Akun (`users`)
Menyimpan identitas pengguna untuk seluruh peran dalam sistem presensi.

| Nama Kolom | Tipe Fisik Database | Nullable? | Key / Indeks | Default Value | Deskripsi Bisnis & Batasan Nilai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | TIDAK | PK | *Auto Increment* | ID penanda unik akun pengguna. |
| `simpikat_id` | `BIGINT UNSIGNED` | YA | Indeks | `NULL` | ID Akun Pengguna permanen pada database SIMPIKAT (*Immutable Anchor* sinkronisasi lintas sistem). |
| `username` | `VARCHAR(100)` | YA | UK | `NULL` | Username login unik (bebas karakter alphanumeric, misal `miaangelina`). |
| `nik` | `VARCHAR(255)` | TIDAK | UK | - | Nomor Induk Karyawan / Kode Identitas Pengguna (Unik). |
| `nama_lengkap` | `VARCHAR(255)` | YA | - | `NULL` | Nama lengkap resmi pemilik akun. |
| `email` | `VARCHAR(255)` | TIDAK | UK | - | Alamat email unik untuk login & notifikasi. |
| `password` | `VARCHAR(255)` | TIDAK | - | - | Password terenkripsi bcrypt/argon2 (`hashed`). |
| `role` | `VARCHAR(255)` | TIDAK | Indeks | - | Peran: `'admin'`, `'tutor'`, `'kepala_sekolah'`, `'murid'`, `'magang'`. |
| `no_hp` | `VARCHAR(255)` | YA | - | `NULL` | Nomor telepon WhatsApp aktif. |
| `foto` | `VARCHAR(255)` | YA | - | `NULL` | Path berkas foto profil pengguna. |
| `is_active` | `BOOLEAN` | TIDAK | Indeks | `1` | Status aktif: `1` (Aktif dapat login), `0` (Diblokir). |
| `email_verified_at` | `TIMESTAMP` | YA | - | `NULL` | Waktu verifikasi email. |
| `remember_token` | `VARCHAR(100)` | YA | - | `NULL` | Token sesi ingat saya (*remember me*). |
| `created_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu registrasi akun. |
| `updated_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu pembaruan akun terakhir. |

---

#### 5.2. Entitas Profil Tutor (`tutor`)
Menyimpan data profil profesional tutor pengajar PKBM Pikat.

| Nama Kolom | Tipe Fisik Database | Nullable? | Key / Indeks | Default Value | Deskripsi Bisnis & Batasan Nilai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | TIDAK | PK | *Auto Increment* | ID penanda unik data tutor. |
| `user_id` | `BIGINT UNSIGNED` | TIDAK | FK, UK | - | Relasi One-to-One ke `users.id` (CASCADE on delete). |
| `nik` | `VARCHAR(255)` | YA | UK | `NULL` | NIK tutor penunjang sinkronisasi data. |
| `nama_lengkap` | `VARCHAR(255)` | TIDAK | - | - | Nama lengkap beserta gelar akademik. |
| `jabatan` | `VARCHAR(255)` | YA | - | `NULL` | Posisi penugasan (Tutor Kesetaraan / Kursus). |
| `email` | `VARCHAR(255)` | YA | - | `NULL` | Email kontak tutor. |
| `alamat` | `TEXT` | YA | - | `NULL` | Alamat domisili tempat tinggal tutor. |
| `no_hp` | `VARCHAR(255)` | YA | - | `NULL` | Nomor handphone/WhatsApp tutor. |
| `foto` | `VARCHAR(255)` | YA | - | `NULL` | Path berkas foto formal tutor. |
| `created_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu data dibuat. |
| `updated_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu data diperbarui. |

---

#### 5.3. Entitas Profil Murid (`murid`)
Menyimpan biodata peserta didik pendidikan kesetaraan PKBM Pikat.

| Nama Kolom | Tipe Fisik Database | Nullable? | Key / Indeks | Default Value | Deskripsi Bisnis & Batasan Nilai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | TIDAK | PK | *Auto Increment* | ID penanda unik murid. |
| `user_id` | `BIGINT UNSIGNED` | YA | FK, UK | `NULL` | Relasi ke `users.id` jika murid memiliki akses login mandiri. |
| `kelas_id` | `BIGINT UNSIGNED` | YA | FK, Indeks | `NULL` | Relasi ke rombel `kelas.id` (RESTRICT on delete). |
| `tutor_id` | `BIGINT UNSIGNED` | YA | FK, Indeks | `NULL` | Relasi ke `tutor.id` pembimbing utama (SET NULL). |
| `no_absen` | `VARCHAR(255)` | YA | - | `NULL` | Nomor urut absen di rombel kelas. |
| `nis` | `VARCHAR(30)` | YA | - | `NULL` | Nomor Induk Siswa lokal / SIMPIKAT (`nomor_induk`). |
| `nisn` | `VARCHAR(255)` | YA | UK | `NULL` | Nomor Induk Siswa Nasional dari Dapodik. |
| `nik` | `VARCHAR(30)` | YA | - | `NULL` | Nomor Induk Kependudukan (NIK KTP/KK 16 Digit) murid. |
| `nama_murid` | `VARCHAR(255)` | TIDAK | Indeks | - | Nama lengkap peserta ajar. |
| `is_abk` | `BOOLEAN` | TIDAK | Indeks | `0` | Penanda Anak Berkebutuhan Khusus (ABK penentu tarif SK). |
| `status_murid` | `VARCHAR(255)` | TIDAK | Indeks | `'aktif'` | Status: `'aktif'`, `'alumni'`, `'cuti'`, `'nonaktif'`. |
| `no_hp` | `VARCHAR(255)` | YA | - | `NULL` | Nomor kontak murid / orang tua. |
| `nama_wali` | `VARCHAR(255)` | YA | - | `NULL` | Nama orang tua / wali penanggung jawab. |
| `deleted_at` | `TIMESTAMP` | YA | - | `NULL` | Kolom soft deletes untuk arsip data kelulusan/mutasi. |
| `created_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu murid terdaftar. |
| `updated_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu data murid diperbarui. |

---

#### 5.4. Entitas Presensi Tutor (`presensi`)
Menyimpan riwayat catatan sesi KBM kehadiran tutor pengajar dengan murid.

| Nama Kolom | Tipe Fisik Database | Nullable? | Key / Indeks | Default Value | Deskripsi Bisnis & Batasan Nilai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | TIDAK | PK | *Auto Increment* | ID penanda sesi presensi KBM. |
| `tutor_id` | `BIGINT UNSIGNED` | TIDAK | FK, Indeks | - | Relasi ke `tutor.id` yang mengajar (RESTRICT). |
| `murid_id` | `BIGINT UNSIGNED` | TIDAK | FK, Indeks | - | Relasi ke `murid.id` yang diajar (RESTRICT). |
| `lokasi_presensi_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | Titik geofence presensi yang diverifikasi (SET NULL). |
| `kategori_tutorial_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | Kategori tutorial SK penentu honorarium. |
| `jadwal_kerja_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | Shift kerja yang diikuti (Nullable). |
| `jadwal_sesi_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | Tautan ke sesi jadwal yang direalisasikan. |
| `kode_pertemuan` | `VARCHAR(64)` | YA | Indeks | `NULL` | Identitas pengelompokan sesi mengajar multi-murid dalam 1 kali pertemuan. |
| `moda_pembelajaran` | `VARCHAR(255)` | YA | - | `'sekolah'` | Moda: `'sekolah'`, `'kunjungan_rumah'`, `'online'`. |
| `link_daring` | `TEXT` | YA | - | `NULL` | Tautan ruang virtual jika moda `'online'`. |
| `durasi_pilihan` | `DECIMAL(4,2)` | YA | - | `NULL` | Durasi sesi disepakati dalam satuan jam (misal 1.50, 2.00). |
| `nominal_honor_snapshot` | `DECIMAL(12,2)` | YA | - | `NULL` | **Snapshot Historis**: Nominal honor SK saat transaksi. |
| `is_flat_pertemuan_snapshot` | `BOOLEAN` | YA | - | `NULL` | **Snapshot Historis**: Penanda apakah sesi menggunakan tarif flat per pertemuan (`1`) atau per murid (`0`). |
| `tgl_presensi` | `DATE` | TIDAK | Indeks | - | Tanggal sesi berlangsung. |
| `jam_mulai` | `TIME` | YA | - | `NULL` | Waktu clock-in tutor (WIB). |
| `jam_selesai` | `TIME` | YA | - | `NULL` | Waktu clock-out tutor (WIB, minimal 60 menit setelah mulai). |
| `foto_mulai` | `VARCHAR(255)` | YA | - | `NULL` | Path berkas swafoto clock-in. |
| `foto_selesai` | `VARCHAR(255)` | YA | - | `NULL` | Path berkas swafoto clock-out. |
| `lokasi_mulai` | `TEXT` | YA | - | `NULL` | Koordinat GPS lintang-bujur saat clock-in. |
| `lokasi_selesai` | `TEXT` | YA | - | `NULL` | Koordinat GPS lintang-bujur saat clock-out. |
| `lokasi_akurasi` | `DECIMAL(8,2)` | YA | - | `NULL` | Radius akurasi GPS perangkat dalam meter. |
| `is_mocked` | `BOOLEAN` | TIDAK | - | `0` | Deteksi manipulasi GPS (`1` jika terdeteksi Fake GPS). |
| `status` | `VARCHAR(255)` | YA | Indeks | `'hadir'` | Status kehadiran: `'hadir'`, `'izin'`, `'alpha'`. |
| `shift_nama` | `VARCHAR(255)` | YA | - | `NULL` | Nama shift saat presensi diambil. |
| `status_kehadiran` | `VARCHAR(255)` | YA | - | `NULL` | Ketepatan: `'tepat_waktu'`, `'terlambat'`, `'lebih_awal'`. |
| `menit_keterlambatan` | `INT` | YA | - | `0` | Menit keterlambatan dibanding jadwal masuk. |
| `created_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu baris data dibuat. |
| `updated_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu baris data diubah. |

---

#### 5.5. Entitas Jadwal Sesi KBM (`jadwal_sesi`)
Menyimpan rincian sesi pembelajaran harian terjadwal, sesi pengganti, dan status realisasinya.

| Nama Kolom | Tipe Fisik Database | Nullable? | Key / Indeks | Default Value | Deskripsi Bisnis & Batasan Nilai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | TIDAK | PK | *Auto Increment* | ID penanda unik sesi jadwal. |
| `jadwal_rutin_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | ID pola jadwal mingguan asal (SET NULL on delete). |
| `tutor_id` | `BIGINT UNSIGNED` | TIDAK | FK, Indeks | - | ID tutor yang dijadwalkan mengajar. |
| `murid_id` | `BIGINT UNSIGNED` | TIDAK | FK, Indeks | - | ID murid yang dijadwalkan belajar. |
| `kategori_tutorial_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | ID kategori tutorial SK penentu honor. |
| `jadwal_kerja_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | ID shift kerja terkait. |
| `lokasi_presensi_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | ID lokasi titik presensi target. |
| `tanggal_rencana` | `DATE` | TIDAK | Indeks | - | Tanggal sesi diagendakan. |
| `jam_masuk_rencana` | `TIME` | TIDAK | - | - | Waktu mulai yang diagendakan. |
| `jam_pulang_rencana` | `TIME` | TIDAK | - | - | Waktu selesai yang diagendakan. |
| `durasi_jam` | `DECIMAL(4,2)` | TIDAK | - | `1.50` | Durasi sesi dalam jam. |
| `jenis_sesi` | `VARCHAR(255)` | TIDAK | - | `'rutin'` | Nilai: `'rutin'`, `'pengganti'`, `'insidental'`. |
| `tanggal_asli` | `DATE` | YA | - | `NULL` | Tanggal awal sebelum reschedule jika sesi pengganti. |
| `alasan_penggantian` | `TEXT` | YA | - | `NULL` | Alasan jika sesi merupakan jadwal pengganti. |
| `status` | `VARCHAR(255)` | TIDAK | Indeks | `'terjadwal'` | Nilai: `'terjadwal'`, `'selesai'`, `'reschedule'`, `'dibatalkan'`. |
| `presensi_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | Tautan ke realisasi `presensi.id` tutor. |
| `presensi_murid_id` | `BIGINT UNSIGNED` | YA | FK | `NULL` | Tautan ke realisasi presensi murid. |
| `status_kehadiran_murid` | `VARCHAR(255)` | YA | - | `'belum_presensi'` | Status kehadiran murid: `'hadir'`, `'izin'`, `'sakit'`, `'alpha'`. |
| `catatan` | `TEXT` | YA | - | `NULL` | Catatan materi atau kendala sesi. |
| `created_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu pencatatan sesi. |
| `updated_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu modifikasi status sesi. |

---

#### 5.6. Entitas Master Kategori Tutorial & Tarif SK (`kategori_tutorial`)
Menyimpan tabel acuan tarif honorarium mengajar berdasarkan Surat Keputusan (SK) resmi Kepala PKBM Pikat.

| Nama Kolom | Tipe Fisik Database | Nullable? | Key / Indeks | Default Value | Deskripsi Bisnis & Batasan Nilai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | TIDAK | PK | *Auto Increment* | ID penanda kategori tutorial. |
| `nama_kategori` | `VARCHAR(255)` | TIDAK | - | - | Nama kategori SK (misal: "Tutorial Mandiri ABK"). |
| `jenis_layanan` | `VARCHAR(255)` | TIDAK | - | `'komunitas'` | Jenis: `'komunitas'`, `'dl'` (Daring Lengkap), `'lainnya'`. |
| `durasi_jam` | `DECIMAL(4,2)` | TIDAK | - | `1.50` | Durasi standar per sesi pembelajaran. |
| `is_abk` | `BOOLEAN` | TIDAK | Indeks | `0` | Indikator peruntukan khusus murid ABK. |
| `is_gabungan` | `BOOLEAN` | TIDAK | - | `0` | Indikator kelompok rombel gabungan. |
| `is_flat_pertemuan` | `BOOLEAN` | TIDAK | Indeks | `1` | Indikator skema tarif flat per pertemuan (`1` = 1x tarif per sesi pertemuan berapapun jumlah murid; `0` = dikali jumlah murid). |
| `nominal_honor` | `DECIMAL(12,2)` | TIDAK | - | `0.00` | Besaran honorarium per sesi sesuai SK Kepala PKBM. |
| `is_aktif` | `BOOLEAN` | TIDAK | Indeks | `1` | Status aktif penawaran kategori ini. |
| `urutan` | `INT` | TIDAK | - | `0` | Urutan penataan pada antarmuka input presensi. |
| `created_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu master dibuat. |
| `updated_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu pembaruan tarif. |

---

#### 5.7. Entitas Titik Lokasi Presensi (`lokasi_presensi`)
Menyimpan koordinat geofencing validasi kehadiran digital.

| Nama Kolom | Tipe Fisik Database | Nullable? | Key / Indeks | Default Value | Deskripsi Bisnis & Batasan Nilai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | TIDAK | PK | *Auto Increment* | ID penanda titik lokasi. |
| `nama_lokasi` | `VARCHAR(255)` | TIDAK | - | - | Nama tempat (misal: "Kampus PKBM Pikat Pusat"). |
| `alamat` | `TEXT` | YA | - | `NULL` | Alamat lengkap lokasi. |
| `tipe` | `VARCHAR(255)` | YA | - | `'sekolah'` | Jenis titik: `'sekolah'`, `'yayasan'`, `'mitra'`, `'privat'`. |
| `latitude` | `DECIMAL(10,7)` | TIDAK | - | - | Koordinat lintang titik pusat geofence. |
| `longitude` | `DECIMAL(10,7)` | TIDAK | - | - | Koordinat bujur titik pusat geofence. |
| `radius_meter` | `INT` | TIDAK | - | `100` | Radius toleransi jarak kehadiran (meter). |
| `is_active` | `BOOLEAN` | TIDAK | Indeks | `1` | Status titik lokasi aktif digunakan. |
| `keterangan` | `TEXT` | YA | - | `NULL` | Catatan penjelas titik lokasi. |
| `created_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu dibuat. |
| `updated_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu diperbarui. |

---

#### 5.8. Entitas Pengaturan Kebijakan Presensi (`pengaturan_presensi`)
Menyimpan parameter toleransi waktu dan kebijakan pembatasan presensi terpusat tingkat lembaga.

| Nama Kolom | Tipe Fisik Database | Nullable? | Key / Indeks | Default Value | Deskripsi Bisnis & Batasan Nilai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | TIDAK | PK | *Auto Increment* | ID konfigurasi kebijakan. |
| `earliest_minutes` | `SMALLINT UNSIGNED` | TIDAK | - | `30` | Batas awal buka absen masuk sebelum jam mulai (menit). |
| `tolerance_minutes` | `SMALLINT UNSIGNED` | TIDAK | - | `30` | Toleransi keterlambatan masuk sebagai Tepat Waktu (menit). |
| `early_checkout_minutes` | `SMALLINT UNSIGNED` | TIDAK | - | `10` | Batas buka presensi pulang sebelum jam selesai (menit). |
| `min_duration_minutes` | `SMALLINT UNSIGNED` | TIDAK | - | `60` | Durasi minimal kehadiran/mengajar sesi mandiri (menit). |
| `strict_schedule_gating` | `BOOLEAN` | TIDAK | - | `1` | Kunci presensi mandiri murid hanya pada hari ada sesi aktif. |
| `keterangan` | `TEXT` | YA | - | `NULL` | Catatan penjelasan SK kebijakan presensi. |
| `updated_by` | `BIGINT UNSIGNED` | YA | FK | `NULL` | ID User administrator yang terakhir mengubah. |
| `created_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu konfigurasi dibuat. |
| `updated_at` | `TIMESTAMP` | YA | - | `CURRENT_TIMESTAMP` | Waktu konfigurasi dimodifikasi. |

---

### 6. MATRIKS KARDINALITAS & INTEGRITAS REFERENSIAL (*REFERENTIAL INTEGRITY*)

Matriks ini merangkum aturan integritas referensial dan aksi pemicu (*Foreign Key Constraints*) pada level basis data:

| Entitas Induk (Parent) | Kardinalitas | Entitas Anak (Child) | Kolom Foreign Key | Aksi On Delete | Rasional Bisnis & Integritas |
| :--- | :---: | :--- | :--- | :---: | :--- |
| `users` | `1 : 1` | `admin` | `admin.user_id` | **CASCADE** | Profil admin tidak bernilai tanpa akun login user. |
| `users` | `1 : 1` | `tutor` | `tutor.user_id` | **CASCADE** | Profil tutor terhapus otomatis jika akun user dihapus. |
| `users` | `1 : 1` | `kepala_sekolah` | `kepala_sekolah.user_id` | **CASCADE** | Profil eksekutif terikat pada akun login user. |
| `users` | `1 : 1` | `magang` | `magang.user_id` | **CASCADE** | Profil peserta magang terikat pada akun user. |
| `users` | `1 : 1` | `murid` | `murid.user_id` | **SET NULL** | Akun login murid opsional; data murid tetap aman jika user dihapus. |
| `users` | `1 : N` | `push_subscriptions` | `push_subscriptions.user_id` | **CASCADE** | Perangkat notifikasi terhapus jika akun user dihapus. |
| `users` | `1 : N` | `presensi_karyawan` | `presensi_karyawan.user_id` | **RESTRICT** | Dilarang menghapus akun yang memiliki rekaman absensi kerja. |
| `jenjang_paket` | `1 : N` | `kelas` | `kelas.jenjang_paket_id` | **RESTRICT** | Mencegah penghapusan jenjang paket yang menampung rombel kelas. |
| `kelas` | `1 : N` | `murid` | `murid.kelas_id` | **RESTRICT** | Dilarang menghapus rombel kelas yang masih memiliki murid terdaftar. |
| `tutor` | `1 : N` | `murid` | `murid.tutor_id` | **SET NULL** | Jika tutor mutasi/keluar, relasi wali murid dikosongkan tanpa menghapus murid. |
| `tutor` | `1 : N` | `presensi` | `presensi.tutor_id` | **RESTRICT** | **Kritis**: Menjaga integritas histori finansial dan audit gaji SK. |
| `murid` | `1 : N` | `presensi` | `presensi.murid_id` | **RESTRICT** | **Kritis**: Menjaga histori jam belajar murid untuk kelulusan. |
| `kategori_tutorial`| `1 : N` | `presensi` | `presensi.kategori_tutorial_id`| **RESTRICT** | Master tarif SK tidak boleh dihapus jika sudah digunakan di presensi. |
| `lokasi_presensi` | `1 : N` | `presensi` | `presensi.lokasi_presensi_id` | **SET NULL** | Titik lokasi presensi dapat diarsipkan/dihapus tanpa merusak data KBM. |
| `jadwal_rutin` | `1 : N` | `jadwal_sesi` | `jadwal_sesi.jadwal_rutin_id` | **SET NULL** | Sesi KBM yang telah diagendakan tetap bertahan meski pola diubah. |
| `tutor` | `1 : N` | `pengajuan_lupa_lapor` | `pengajuan_lupa_lapor.tutor_id` | **RESTRICT** | Menjaga histori permohonan retroaktif tutor. |
| `tutor` | `1 : N` | `pengajuan_izin_sakit` | `pengajuan_izin_sakit.tutor_id` | **RESTRICT** | Menjaga arsip surat dokter dan perizinan tutor. |
| `users` | `1 : N` | `pengaturan_presensi` | `pengaturan_presensi.updated_by` | **SET NULL** | Jejak administrator pengubah kebijakan; jika akun admin dihapus data kebijakan tetap aman. |
| `users` | `1 : N` | `jadwal_kerja_karyawan` | `jadwal_kerja_karyawan.user_id` | **CASCADE** | Penugasan jadwal kerja WFO/WFH harian terikat pada akun pengguna (unik per `user_id` + `tanggal`). |
| `jadwal_kerja` | `1 : N` | `jadwal_kerja_karyawan` | `jadwal_kerja_karyawan.jadwal_kerja_id` | **SET NULL** | Referensi shift kerja pada penugasan harian bersifat opsional dan aman jika shift dihapus. |
| `kategori_lembur` | `1 : N` | `kegiatan_lembur` | `kegiatan_lembur.kategori_lembur_id` | **CASCADE** | Agenda kegiatan lembur/rapat merujuk pada master kategori lembur (`cascadeOnDelete`). |
| `kegiatan_lembur` | `1 : N` | `presensi_lembur` | `presensi_lembur.kegiatan_lembur_id` | **SET NULL** | Riwayat presensi lembur tetap terjaga (nullable) apabila agenda kegiatan induk dihapus, dilengkapi unique index komposit `(kegiatan_lembur_id, user_id)`. |
| `users` | `1 : N` | `presensi_lembur` | `presensi_lembur.user_id` | **CASCADE** | Presensi lembur terikat akun pengguna yang hadir. |
| `payroll_periods` | `1 : N` | `payroll_items` | `payroll_items.period_id` | **CASCADE** | Snapshot item payroll terikat pada siklus periode bulanan. |
| `users` | `1 : N` | `payroll_items` | `payroll_items.user_id` | **SET NULL** | Referensi akun penerima honor multi-peran (Admin/Kepsek/Tutor) pada snapshot item payroll. |
| `presensi_lembur` | `1 : N` | `payroll_items` | `payroll_items.presensi_lembur_id` | **SET NULL** | Item audit payroll tetap aman jika data presensi lembur diarsipkan. |

---

### 7. ANALISIS NORMALISASI DATA (NORMALIZATION ANALYSIS)

#### 7.1. Bentuk Normal Pertama (1NF)
- **Atomisitas Nilai:** Seluruh atribut hanya menyimpan nilai tunggal. Pola jadwal KBM mingguan tidak disimpan dalam bentuk string koma (*misal: "Senin, Rabu, Jumat"*), melainkan dinormalisasi menjadi satu baris per hari pada tabel `jadwal_rutin`.
- **Bebas Repeating Groups:** Bukti swafoto dipisahkan secara eksplisit berdasarkan tahapan (`foto_mulai` dan `foto_selesai`) bukan kolom bernomor berulang.
- **Kunci Utama Unik:** Setiap entitas memiliki `id` bertipe `BIGINT UNSIGNED` sebagai Primary Key tunggal.

#### 7.2. Bentuk Normal Kedua (2NF)
- Seluruh tabel berada dalam kondisi **1NF**.
- Semua tabel menggunakan kunci primer artifisial (`id`), sehingga tidak terdapat ketergantungan parsial (*partial functional dependency*) yang umumnya muncul pada tabel berkunci komposit (*composite primary key*).
- Seluruh atribut non-kunci bergantung secara fungsional penuh pada Primary Key masing-masing tabel.

#### 7.3. Bentuk Normal Ketiga (3NF) & Pengecualian Terkendali
- **Bebas Ketergantungan Transitif:** Data rombel kelas (`nama_kelas`, `tingkat`) berada di tabel `kelas`, bukan di tabel `murid`. Data jenjang (`kode`, `nama_jenjang`) berada di tabel `jenjang_paket`. Murid hanya menyimpan `kelas_id`.
- **Rasional Denormalisasi Terkendali (*Snapshot Pricing*)**:
  - Pada tabel `presensi`, terdapat kolom `nominal_honor_snapshot` yang menyalin nominal dari `kategori_tutorial.nominal_honor` pada saat sesi clock-in berlangsung.
  - **Justifikasi Bisnis**: Hal ini dilakukan secara sengaja (*Controlled Denormalization for Historical Integrity*). Apabila di masa depan SK Kepala PKBM menaikkan tarif kategori tutorial, rekaman slip gaji tutor untuk bulan-bulan lampau tidak boleh ikut berubah, melainkan tetap mengacu pada nominal saat presensi terjadi.

---

### 8. PEMETAAN KE IMPLEMENTASI KODE (LARAVEL 12)

#### 8.1. Pemetaan Relasi Eloquent Models

```php
// app/Models/User.php
public function tutor(): HasOne {
    return $this->hasOne(Tutor::class);
}
public function murid(): HasOne {
    return $this->hasOne(Murid::class, 'user_id');
}
public function pushSubscriptions(): HasMany {
    return $this->hasMany(PushSubscription::class, 'user_id');
}

// app/Models/Tutor.php
public function user(): BelongsTo {
    return $this->belongsTo(User::class);
}
public function presensis(): HasMany {
    return $this->hasMany(Presensi::class);
}
public function murids(): HasMany {
    return $this->hasMany(Murid::class, 'tutor_id');
}
public function jadwalSesis(): HasMany {
    return $this->hasMany(JadwalSesi::class);
}

// app/Models/Murid.php
public function relKelas(): BelongsTo {
    return $this->belongsTo(kelas::class, 'kelas_id');
}
public function tutor(): BelongsTo {
    return $this->belongsTo(Tutor::class, 'tutor_id');
}
public function masterJenjang(): HasOneThrough {
    return $this->hasOneThrough(
        JenjangPaket::class,
        kelas::class,
        'id', 'id', 'kelas_id', 'jenjang_paket_id'
    );
}

// app/Models/Presensi.php
public function tutor(): BelongsTo {
    return $this->belongsTo(Tutor::class);
}
public function murid(): BelongsTo {
    return $this->belongsTo(Murid::class, 'murid_id');
}
public function kategoriTutorial(): BelongsTo {
    return $this->belongsTo(KategoriTutorial::class, 'kategori_tutorial_id');
}
public function lokasiPresensi(): BelongsTo {
    return $this->belongsTo(LokasiPresensi::class, 'lokasi_presensi_id');
}
public function jadwalSesi(): BelongsTo {
    return $this->belongsTo(JadwalSesi::class, 'jadwal_sesi_id');
}
```

#### 8.2. Optimasi Kueri & Indeks Database Migrations

Sistem telah dilengkapi indeks komposit pada migrasi Laravel untuk menjamin performa kueri frekuensi tinggi:
1. **Laporan & Payroll Tutor:**
   `$table->index(['tutor_id', 'tgl_presensi']);` pada tabel `presensi`.
2. **Riwayat Kehadiran Murid:**
   `$table->index(['murid_id', 'tgl_presensi']);` pada tabel `presensi`.
3. **Filter Sesi Jadwal Harian:**
   `$table->index(['tanggal_rencana', 'status']);` pada tabel `jadwal_sesi`.
4. **Verifikasi Kecepatan Geofence:**
   `$table->index(['is_active', 'tipe']);` pada tabel `lokasi_presensi`.

---

### 9. CHECKLIST VERIFIKASI KUALITAS ERD

- [x] Sintaks Mermaid `erDiagram` valid 100% dan terbebas dari kesalahan parsing markdown.
- [x] Notasi Crow's Foot (`||--||`, `||--o|`, `||--|{`, `||--o{`) digunakan secara presisi sesuai logika domain sistem.
- [x] Relasi Many-to-Many (`M:N`) telah dipecah menjadi entitas perantara (`jadwal_sesi`, `presensi`, `jadwal_rutin`).
- [x] Seluruh entitas memiliki Primary Key (`id PK`) dan Foreign Key (`FK`) yang dideklarasikan secara eksplisit.
- [x] Strategi referensial (`CASCADE`, `RESTRICT`, `SET NULL`) ditentukan untuk melindungi integritas histori keuangan SK dan akademik.
- [x] Kamus data memuat rincian tipe fisik database, nullability, keys, default values, dan deskripsi bisnis.
- [x] Nomenklatur peserta ajar terstandardisasi penuh menggunakan istilah **Murid**.
- [x] Tersimpan pada direktori dokumentasi resmi: `docs/erd_sistem_informasi_presensi_pkbmpikat.md`.
