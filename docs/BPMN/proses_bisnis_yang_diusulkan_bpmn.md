# DOKUMENTASI PROSES BISNIS YANG DIUSULKAN (TO-BE PROCESS)
## Sistem Presensi Digital Berbasis Web - PKBM Pintar Berbakat (PKBM Pikat)
**Standar Pemodelan:** Business Process Model and Notation (BPMN 2.0)
**Metodologi Swimlane:** Strict Actor-Isolated Swimlanes (Pemisahan Tegas Antar-Aktor & Sistem)
**Format Sinkronisasi:** Draw.io XML (`docs/BPMN/Proses Bisnis yang Diusulkan.drawio`) & Mermaid.js Markdown

---

## 1. Analisis Komprehensif Sistem Presensi PKBM Pintar Berbakat

PKBM Pintar Berbakat menyelenggarakan kegiatan belajar mengajar (KBM) multi-jenjang (Paket A, Paket B, dan Paket C), bimbingan tutorial fleksibel, serta tata kelola administrasi akademik operasional. Berdasarkan analisis menyeluruh terhadap arsitektur perangkat lunak, skema basis data, rute aplikasi, dan peran manajerial, sistem presensi digital dirancang untuk mengintegrasikan proses operasional yang sebelumnya terfragmentasi menjadi satu ekosistem terpadu.

### 1.1. Taksonomi Aktor & Tanggung Jawab Swimlane

| Aktor / Entitas | Peran Operasional & Cakupan Tanggung Jawab | Entitas Tabel Basis Data |
| :--- | :--- | :--- |
| **Super Admin** | Konfigurasi master data pengguna, akademik, penugasan jadwal KBM, jadwal shift magang, verifikasi izin, dan rekapitulasi penggajian. | `admin`, `users` |
| **Kepala Sekolah** | Pemantauan presensi harian real-time, approval pengajuan lupa lapor, approval permohonan izin/sakit, otorisasi payroll SK, dan ekspor laporan PDF. | `kepala_sekolah`, `users` |
| **Tutor** | Presensi KBM harian (Clock-In/Clock-Out) berbasis kamera selfie & radius GPS Haversine, mengajukan lupa lapor, pengajuan izin, dan unduh slip gaji. | `tutor`, `users` |
| **Murid** | Presensi mandiri bimbingan belajar melalui portal murid, validasi kehadiran sesi ajar bersama tutor, dan pantau riwayat belajar. | `murid`, `users` |
| **Magang** | Presensi kerja harian (Clock-In/Clock-Out) radius ketat 100 meter dari kampus PKBM Pikat, kepatuhan shift kerja, dan pengajuan izin. | `magang`, `users` |
| **Sistem Presensi** | Mesin komputasi Laravel, validasi geolocation Haversine, kompresi berkas foto, kalkulasi honor SK, service worker PWA push notification, dan database. | `presensi`, `presensi_karyawan`, dll. |

---

## 2. Matriks Katalog 21 Proses Bisnis yang Diusulkan (Proposed Business Process)

| Kode PB | Nama Proses Bisnis | Aktor yang Terlibat | Output Utama / State Akhir |
| :---: | :--- | :--- | :--- |
| **PB-01** | Proses Bisnis Autentikasi & Login Multi-Role | Pengguna, Sistem Presensi | Alur masuk sistem bagi pengguna dengan proteksi rate limiting, dual-field identifier (NIK/Email), verifikasi status akun aktif, dan satu titik akhir selesai |
| **PB-02** | Proses Bisnis Integrasi SSO SIMPIKAT | Pengguna, Sistem SIMPIKAT, Sistem Presensi | Alur otentikasi terpusat dari platform SIMPIKAT menuju Sistem Presensi PKBM Pikat dengan validasi signature token JWT dan satu titik akhir selesai |
| **PB-03** | Proses Bisnis Profil & Langganan Notifikasi Push (VAPID) | Pengguna, Sistem Presensi | Alur registrasi Service Worker browser untuk menerima push notification pengingat presensi dengan satu titik akhir selesai |
| **PB-04** | Proses Bisnis Pengelolaan Data Master Pengguna | Super Admin, Sistem Presensi | Alur pendaftaran dan pengelolaan pengguna multi-peran oleh Super Admin dengan validasi keunikan NIK/Email dan satu titik akhir selesai |
| **PB-05** | Proses Bisnis Pengelolaan Struktur Data Akademik | Super Admin, Sistem Presensi | Alur konfigurasi entitas Jenjang Paket (A/B/C), Kelas (1-12), dan Kategori Tutorial dengan validasi relasi dan satu titik akhir selesai |
| **PB-06** | Proses Bisnis Konfigurasi Titik Lokasi Presensi & Geofence | Super Admin, Sistem Presensi | Alur penentuan koordinat latitude/longitude dan radius toleransi geofence pada peta Leaflet dengan satu titik akhir selesai |
| **PB-07** | Proses Bisnis Pengelolaan Jadwal Rutin KBM & Penugasan Tutor | Super Admin, Tutor, Sistem Presensi | Alur penyusunan agenda bimbingan rutin mingguan dengan deteksi bentrok jadwal pengajar/kelas dan satu titik akhir selesai |
| **PB-08** | Proses Bisnis Pengelolaan Jadwal Sesi Khusus & Reschedule | Tutor, Kepala Sekolah, Sistem Presensi | Alur pengajuan perubahan jam KBM oleh Tutor dengan verifikasi persetujuan Kepala Sekolah yang bermuara pada satu titik akhir selesai |
| **PB-09** | Proses Bisnis Pengelolaan Jadwal Shift Kerja Magang | Super Admin, Magang, Sistem Presensi | Alur penetapan jam kerja shift magang dengan validasi rentang waktu logis dan satu titik akhir selesai |
| **PB-10** | Proses Bisnis Presensi Masuk Pembelajaran Tutor dan Murid | Tutor, Murid, Sistem Presensi | Alur presensi kehadiran KBM dengan validasi ganda sensor/GPS dan radius geofence Haversine, dengan seluruh cabang bermuara pada satu titik akhir selesai |
| **PB-11** | Proses Bisnis Presensi Masuk Karyawan Magang | Magang, Sistem Presensi | Alur clock-in magang dengan evaluasi ketat batas radius 100m dari kampus dan satu titik akhir selesai |
| **PB-12** | Proses Bisnis Presensi Masuk Admin dan Kepala Sekolah | Super Admin, Kepala Sekolah, Sistem Presensi | Alur clock-in pimpinan dengan perekaman koordinat riil dan dispensasi bypass radius dinas luar menuju satu titik akhir selesai |
| **PB-13** | Proses Bisnis Presensi Keluar Pembelajaran Tutor (Clock-Out) | Tutor, Sistem Presensi | Alur clock-out KBM dengan evaluasi kelayakan durasi bimbingan, swafoto akhir, dan penguncian honor SK menuju satu titik akhir selesai |
| **PB-14** | Proses Bisnis Presensi Keluar Karyawan Magang | Magang, Sistem Presensi | Alur clock-out magang dengan evaluasi jam selesai shift harian dan satu titik akhir selesai |
| **PB-15** | Proses Bisnis Presensi Keluar Admin dan Kepala Sekolah | Super Admin, Kepala Sekolah, Sistem Presensi | Alur checkout instan tanpa batasan waktu tunggu bagi pimpinan operasional PKBM menuju satu titik akhir selesai |
| **PB-16** | Proses Bisnis Pengajuan dan Verifikasi Izin / Sakit | Tutor, Kepala Sekolah, Sistem Presensi | Alur pengajuan izin atau sakit dengan lampiran dokumen bukti medis oleh Tutor, peninjauan oleh Kepala Sekolah, dengan percabangan terpisah yang bermuara pada satu titik akhir selesai |
| **PB-17** | Proses Bisnis Pengajuan dan Verifikasi Lupa Lapor Presensi | Tutor, Super Admin, Kepala Sekolah, Sistem Presensi | Alur pengajuan kehadiran retroaktif oleh Tutor akibat kendala teknis (alasan minimal 10 karakter), peninjauan dan persetujuan terkoordinasi oleh Kepala Sekolah atau Super Admin (Dual-Authority Review), dengan percabangan terpisah yang bermuara pada satu titik akhir selesai |
| **PB-18** | Proses Bisnis Monitoring Kehadiran Real-Time & Papan Pemantauan | Kepala Sekolah, Sistem Presensi | Alur pemantauan live kehadiran harian dengan deteksi anomali keterlambatan/lokasi dan satu titik akhir selesai |
| **PB-19** | Proses Bisnis Rekapitulasi Laporan Kehadiran & Ekspor Berkas | Super Admin, Sistem Presensi | Alur penyaringan laporan presensi dengan opsi pemilihan format ekspor (Excel atau PDF) menuju satu titik akhir selesai |
| **PB-20** | Proses Bisnis Perhitungan Penggajian Tutor Berbasis SK | Super Admin, Kepala Sekolah, Tutor, Sistem Presensi | Alur penggajian tutor diawali dari Super Admin yang memilih periode bulan secara vertikal ke bawah di swimlane admin, diproses oleh sistem, disahkan oleh Kepala Sekolah, dan bermuara pada satu titik akhir selesai |
| **PB-21** | Proses Bisnis Pengelolaan Presensi Lembur, Rapat, & Integrasi Payroll Multi-Peran | Super Admin, Kepala Sekolah, Tutor, Sistem Presensi | Alur penjadwalan rapat dinas/guru, presensi check-in rapat, pengajuan lembur mandiri, verifikasi pimpinan, dan integrasi honor kehadiran harian pegawai (Rp 25.000/hari) serta lembur sesi flat ke slip gaji resmi menuju satu titik akhir selesai |

---

## 3. Rincian & Diagram Alur Swimlane 21 Proses Bisnis (BPMN 2.0)

### 3.1. PB-01 Autentikasi & Login Multi-Role
**Kode Proses:** `PB-01`  
**Halaman Draw.io:** `PB-01 Autentikasi & Login Multi-Role`  
**Deskripsi Alur:** Alur masuk sistem bagi pengguna dengan proteksi rate limiting, dual-field identifier (NIK/Email), verifikasi status akun aktif, dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Pengguna`**:
  - Buka Halaman Login dan Input Kredensial
  - Data Kredensial NIK atau Email dan Password
  - Masuk ke Dashboard Sesuai Hak Akses
  - Pesan Peringatan Kredensial Salah atau Akun Nonaktif
- **Lane `Sistem Presensi`**:
  - Apakah Terkena Rate Limit?
  - Apakah User Ditemukan dan Password Valid?
  - Apakah Status Akun Aktif?
  - Regenerasi Sesi dan Catat Login History

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-01_actor [" 🏊 Pengguna "]
        direction TB
        PB-01_actor_start(["🟢 Mulai"])
        PB-01_actor_open_login["Buka Halaman Login dan Input Kredensial"]
        PB-01_actor_input_cred[/"📄 Data Kredensial NIK atau Email dan Password"/]
        PB-01_actor_show_dash["Masuk ke Dashboard Sesuai Hak Akses"]
        PB-01_actor_out_err[/"📄 Pesan Peringatan Kredensial Salah atau Akun Nonaktif"/]
        PB-01_actor_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-01_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-01_system_rate_limit{"Apakah Terkena Rate Limit?"}
        PB-01_system_chk_user{"Apakah User Ditemukan dan Password Valid?"}
        PB-01_system_chk_status{"Apakah Status Akun Aktif?"}
        PB-01_system_db_sess[("💾 Regenerasi Sesi dan Catat Login History")]
        PB-01_system_redirect["Arahkan Route ke Dashboard Sesuai Role"]
    end

    PB-01_actor_start --> PB-01_actor_open_login
    PB-01_actor_open_login -- "Isi Form" --> PB-01_actor_input_cred
    PB-01_actor_input_cred -- "Kirim Form POST" --> PB-01_system_rate_limit
    PB-01_system_rate_limit -- "Ya Terblokir Rate Limit" --> PB-01_actor_out_err
    PB-01_system_rate_limit -- "Tidak Aman" --> PB-01_system_chk_user
    PB-01_system_chk_user -- "Tidak Kredensial Salah" --> PB-01_actor_out_err
    PB-01_system_chk_user -- "Ya Kredensial Cocok" --> PB-01_system_chk_status
    PB-01_system_chk_status -- "Tidak Akun Dinonaktifkan" --> PB-01_actor_out_err
    PB-01_system_chk_status -- "Ya Akun Aktif" --> PB-01_system_db_sess
    PB-01_system_db_sess -- "Sesi Diterbitkan" --> PB-01_system_redirect
    PB-01_system_redirect -- "Respons Redirect 302" --> PB-01_actor_show_dash
    PB-01_actor_show_dash -- "Sesi Aktif" --> PB-01_actor_end
    PB-01_actor_out_err -- "Login Ditolak" --> PB-01_actor_end
```

---

### 3.2. PB-02 Integrasi Single Sign-On (SSO) SIMPIKAT
**Kode Proses:** `PB-02`  
**Halaman Draw.io:** `PB-02 Integrasi Single Sign-On (SSO) SIMPIKAT`  
**Deskripsi Alur:** Alur otentikasi terpusat dari platform SIMPIKAT menuju Sistem Presensi PKBM Pikat dengan validasi signature token JWT dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Pengguna`**:
  - Buka Portal SIMPIKAT dan Klik Menu Presensi
  - Terbuka Aplikasi Presensi dalam Status Terotentikasi
  - Pesan Error Token SSO Kadaluarsa atau Palsu
- **Lane `Sistem SIMPIKAT`**:
  - Generate SSO Token dan Signature HMAC JWT
  - Payload Token JWT dan Signature URL
  - Redirect Browser ke URL Presensi dengan Token
- **Lane `Sistem Presensi`**:
  - Apakah Token Valid dan Belum Kadaluarsa?
  - Sinkronkan atau Cari User Berdasarkan NIK/Email
  - Login User Otomatis dan Buat Sesi Lokal

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-02_actor [" 🏊 Pengguna "]
        direction TB
        PB-02_actor_start(["🟢 Mulai"])
        PB-02_actor_click_sso["Buka Portal SIMPIKAT dan Klik Menu Presensi"]
        PB-02_actor_access_pikat["Terbuka Aplikasi Presensi dalam Status Terotentikasi"]
        PB-02_actor_out_sso_err[/"📄 Pesan Error Token SSO Kadaluarsa atau Palsu"/]
        PB-02_actor_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-02_simpikat [" 🏊 Sistem SIMPIKAT "]
        direction TB
        PB-02_simpikat_gen_token["Generate SSO Token dan Signature HMAC JWT"]
        PB-02_simpikat_out_token[/"📄 Payload Token JWT dan Signature URL"/]
        PB-02_simpikat_redirect_pikat["Redirect Browser ke URL Presensi dengan Token"]
    end

    subgraph Lane_PB-02_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-02_system_val_token{"Apakah Token Valid dan Belum Kadaluarsa?"}
        PB-02_system_sync_user[("💾 Sinkronkan atau Cari User Berdasarkan NIK/Email")]
        PB-02_system_auth_login["Login User Otomatis dan Buat Sesi Lokal"]
    end

    PB-02_actor_start --> PB-02_actor_click_sso
    PB-02_actor_click_sso -- "Permintaan Akses" --> PB-02_simpikat_gen_token
    PB-02_simpikat_gen_token -- "Enkripsi Token" --> PB-02_simpikat_out_token
    PB-02_simpikat_out_token -- "Siapkan URL Redirect" --> PB-02_simpikat_redirect_pikat
    PB-02_simpikat_redirect_pikat -- "Kirim Token SSO" --> PB-02_system_val_token
    PB-02_system_val_token -- "Tidak Token Tidak Sah" --> PB-02_actor_out_sso_err
    PB-02_system_val_token -- "Ya Token Sah" --> PB-02_system_sync_user
    PB-02_system_sync_user -- "Data User Ditemukan" --> PB-02_system_auth_login
    PB-02_system_auth_login -- "Akses Diberikan" --> PB-02_actor_access_pikat
    PB-02_actor_access_pikat -- "SSO Berhasil" --> PB-02_actor_end
    PB-02_actor_out_sso_err -- "SSO Ditolak" --> PB-02_actor_end
```

---

### 3.3. PB-03 Profil & Web Push Notification (VAPID)
**Kode Proses:** `PB-03`  
**Halaman Draw.io:** `PB-03 Profil & Web Push Notification (VAPID)`  
**Deskripsi Alur:** Alur registrasi Service Worker browser untuk menerima push notification pengingat presensi dengan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Pengguna`**:
  - Buka Menu Profil dan Klik Aktifkan Notifikasi
  - Izinkan Notifikasi di Browser?
  - Data Kunci Enkripsi dan Endpoint Browser
  - Notifikasi Push Uji Coba Berhasil
- **Lane `Sistem Presensi`**:
  - Kirim Public VAPID Key ke Service Worker Browser
  - Simpan Subscription ke Tabel push_subscriptions
  - Kirim Paket Push Melalui Protokol WebPush

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-03_actor [" 🏊 Pengguna "]
        direction TB
        PB-03_actor_start(["🟢 Mulai"])
        PB-03_actor_open_profile["Buka Menu Profil dan Klik Aktifkan Notifikasi"]
        PB-03_actor_grant_perm{"Izinkan Notifikasi di Browser?"}
        PB-03_actor_in_sub[/"📄 Data Kunci Enkripsi dan Endpoint Browser"/]
        PB-03_actor_out_push[/"📄 Notifikasi Push Uji Coba Berhasil"/]
        PB-03_actor_out_cancel[/"📄 Notifikasi Browser Tetap Nonaktif"/]
        PB-03_actor_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-03_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-03_system_get_vapid["Kirim Public VAPID Key ke Service Worker Browser"]
        PB-03_system_db_sub[("💾 Simpan Subscription ke Tabel push_subscriptions")]
        PB-03_system_send_test["Kirim Paket Push Melalui Protokol WebPush"]
    end

    PB-03_actor_start --> PB-03_actor_open_profile
    PB-03_actor_open_profile -- "Minta Kunci VAPID" --> PB-03_system_get_vapid
    PB-03_system_get_vapid -- "Dialog Izin Browser" --> PB-03_actor_grant_perm
    PB-03_actor_grant_perm -- "Tidak Izin Ditolak" --> PB-03_actor_out_cancel
    PB-03_actor_grant_perm -- "Ya Izin Diberikan" --> PB-03_actor_in_sub
    PB-03_actor_in_sub -- "Kirim Payload Subscription" --> PB-03_system_db_sub
    PB-03_system_db_sub -- "Data Tersimpan" --> PB-03_system_send_test
    PB-03_system_send_test -- "Push Notification Masuk" --> PB-03_actor_out_push
    PB-03_actor_out_push -- "Push Aktif" --> PB-03_actor_end
    PB-03_actor_out_cancel -- "Push Batal" --> PB-03_actor_end
```

---

### 3.4. PB-04 Pengelolaan Data Master Pengguna
**Kode Proses:** `PB-04`  
**Halaman Draw.io:** `PB-04 Pengelolaan Data Master Pengguna`  
**Deskripsi Alur:** Alur pendaftaran dan pengelolaan pengguna multi-peran oleh Super Admin dengan validasi keunikan NIK/Email dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Pilih Menu Master User dan Tentukan Kategori Peran
  - Data Formulir Pengguna (NIK, Nama, Email, Status)
  - Notifikasi Berhasil: Akun Pengguna Disimpan
  - Peringatan Validasi: NIK atau Email Duplikat
- **Lane `Sistem Presensi`**:
  - Apakah NIK dan Email Unik Serta Format Benar?
  - Hash Password Menggunakan Algoritma Bcrypt
  - Insert Data ke Tabel users dan Tabel Peran Terkait
  - Buat Flash Alert Sukses dan Refresh Tabel Pengguna

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-04_admin [" 🏊 Super Admin "]
        direction TB
        PB-04_admin_start(["🟢 Mulai"])
        PB-04_admin_choose_role["Pilih Menu Master User dan Tentukan Kategori Peran"]
        PB-04_admin_input_form[/"📄 Data Formulir Pengguna (NIK, Nama, Email, Status)"/]
        PB-04_admin_out_msg[/"📄 Notifikasi Berhasil: Akun Pengguna Disimpan"/]
        PB-04_admin_out_err[/"📄 Peringatan Validasi: NIK atau Email Duplikat"/]
        PB-04_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-04_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-04_system_val_unique{"Apakah NIK dan Email Unik Serta Format Benar?"}
        PB-04_system_hash_pwd["Hash Password Menggunakan Algoritma Bcrypt"]
        PB-04_system_db_insert[("💾 Insert Data ke Tabel users dan Tabel Peran Terkait")]
        PB-04_system_ret_success["Buat Flash Alert Sukses dan Refresh Tabel Pengguna"]
    end

    PB-04_admin_start --> PB-04_admin_choose_role
    PB-04_admin_choose_role -- "Input Form Pengguna" --> PB-04_admin_input_form
    PB-04_admin_input_form -- "Kirim Form Tambah User" --> PB-04_system_val_unique
    PB-04_system_val_unique -- "Tidak Data Tidak Valid" --> PB-04_admin_out_err
    PB-04_system_val_unique -- "Ya Valid & Unik" --> PB-04_system_hash_pwd
    PB-04_system_hash_pwd -- "Password Terenkripsi" --> PB-04_system_db_insert
    PB-04_system_db_insert -- "Commit Transaksi" --> PB-04_system_ret_success
    PB-04_system_ret_success -- "Kirim Notifikasi Sukses" --> PB-04_admin_out_msg
    PB-04_admin_out_msg -- "User Tersimpan" --> PB-04_admin_end
    PB-04_admin_out_err -- "Input Ditolak" --> PB-04_admin_end
```

---

### 3.5. PB-05 Pengelolaan Data Akademik
**Kode Proses:** `PB-05`  
**Halaman Draw.io:** `PB-05 Pengelolaan Data Akademik`  
**Deskripsi Alur:** Alur konfigurasi entitas Jenjang Paket (A/B/C), Kelas (1-12), dan Kategori Tutorial dengan validasi relasi dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Menu Data Akademik Jenjang, Kelas, Tutorial
  - Formulir Data Akademik Nama, Kode dan Keterangan
  - Daftar Katalog Akademik Terbaru yang Aktif
  - Pesan Error: Kode Akademik Telah Dipakai
- **Lane `Sistem Presensi`**:
  - Apakah Kode Unik dan Relasi Valid?
  - Simpan ke jenjang_paket, kelas, atau kategori_tutorial
  - Perbarui Cache Katalog dan Kirim Status Berhasil

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-05_admin [" 🏊 Super Admin "]
        direction TB
        PB-05_admin_start(["🟢 Mulai"])
        PB-05_admin_open_menu["Buka Menu Data Akademik Jenjang, Kelas, Tutorial"]
        PB-05_admin_crud_input[/"📄 Formulir Data Akademik Nama, Kode dan Keterangan"/]
        PB-05_admin_out_katalog[/"📄 Daftar Katalog Akademik Terbaru yang Aktif"/]
        PB-05_admin_out_err[/"📄 Pesan Error: Kode Akademik Telah Dipakai"/]
        PB-05_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-05_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-05_system_val_rel{"Apakah Kode Unik dan Relasi Valid?"}
        PB-05_system_db_upsert[("💾 Simpan ke jenjang_paket, kelas, atau kategori_tutorial")]
        PB-05_system_notify_ok["Perbarui Cache Katalog dan Kirim Status Berhasil"]
    end

    PB-05_admin_start --> PB-05_admin_open_menu
    PB-05_admin_open_menu -- "Input / Edit Data" --> PB-05_admin_crud_input
    PB-05_admin_crud_input -- "Kirim Parameter" --> PB-05_system_val_rel
    PB-05_system_val_rel -- "Tidak Kode Telah Dipakai" --> PB-05_admin_out_err
    PB-05_system_val_rel -- "Ya Valid" --> PB-05_system_db_upsert
    PB-05_system_db_upsert -- "Data Tersimpan" --> PB-05_system_notify_ok
    PB-05_system_notify_ok -- "Katalog Terupdate" --> PB-05_admin_out_katalog
    PB-05_admin_out_katalog -- "Data Dimutakhirkan" --> PB-05_admin_end
    PB-05_admin_out_err -- "Operasi Dibatalkan" --> PB-05_admin_end
```

---

### 3.6. PB-06 Konfigurasi Lokasi Presensi & Geofence
**Kode Proses:** `PB-06`  
**Halaman Draw.io:** `PB-06 Konfigurasi Lokasi Presensi & Geofence`  
**Deskripsi Alur:** Alur penentuan koordinat latitude/longitude dan radius toleransi geofence pada peta Leaflet dengan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Menu Lokasi Presensi dan Tampilkan Peta Leaflet
  - Titik Koordinat Geografis Lat, Long dan Radius Meter
  - Visual Peta Lingkaran Radius Geofence Baru
  - Pesan Error: Koordinat atau Radius Tidak Logis
- **Lane `Sistem Presensi`**:
  - Apakah Format Koordinat dan Radius Valid?
  - Simpan Titik ke Tabel lokasi_presensi
  - Kalkulasi Poligon Lingkaran dan Update Konfigurasi

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-06_admin [" 🏊 Super Admin "]
        direction TB
        PB-06_admin_start(["🟢 Mulai"])
        PB-06_admin_open_loc["Buka Menu Lokasi Presensi dan Tampilkan Peta Leaflet"]
        PB-06_admin_in_coord[/"📄 Titik Koordinat Geografis Lat, Long dan Radius Meter"/]
        PB-06_admin_out_map[/"📄 Visual Peta Lingkaran Radius Geofence Baru"/]
        PB-06_admin_out_err[/"📄 Pesan Error: Koordinat atau Radius Tidak Logis"/]
        PB-06_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-06_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-06_system_chk_coord{"Apakah Format Koordinat dan Radius Valid?"}
        PB-06_system_db_loc[("💾 Simpan Titik ke Tabel lokasi_presensi")]
        PB-06_system_render_circ["Kalkulasi Poligon Lingkaran dan Update Konfigurasi"]
    end

    PB-06_admin_start --> PB-06_admin_open_loc
    PB-06_admin_open_loc -- "Pilih Titik di Peta" --> PB-06_admin_in_coord
    PB-06_admin_in_coord -- "Kirim Koordinat & Radius" --> PB-06_system_chk_coord
    PB-06_system_chk_coord -- "Tidak Nilai di Luar Batas" --> PB-06_admin_out_err
    PB-06_system_chk_coord -- "Ya Koordinat Valid" --> PB-06_system_db_loc
    PB-06_system_db_loc -- "Simpan ke Database" --> PB-06_system_render_circ
    PB-06_system_render_circ -- "Render Poligon Geofence" --> PB-06_admin_out_map
    PB-06_admin_out_map -- "Geofence Diterapkan" --> PB-06_admin_end
    PB-06_admin_out_err -- "Konfigurasi Ditolak" --> PB-06_admin_end
```

---

### 3.7. PB-07 Pengelolaan Jadwal Rutin KBM & Penugasan
**Kode Proses:** `PB-07`  
**Halaman Draw.io:** `PB-07 Pengelolaan Jadwal Rutin KBM & Penugasan`  
**Deskripsi Alur:** Alur penyusunan agenda bimbingan rutin mingguan dengan deteksi bentrok jadwal pengajar/kelas dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Kalender Jadwal dan Pilih Komponen Pembelajaran
  - Formulir Jadwal KBM Hari, Jam, Mapel, Tutor
  - Peringatan Bentrok: Tutor atau Kelas Telah Terisi
  - Terbitkan Jadwal Rutin ke Kalender Akademik
- **Lane `Tutor`**:
  - Notifikasi Penugasan Jadwal Mengajar Baru
- **Lane `Sistem Presensi`**:
  - Apakah Ada Bentrok Jam dan Pengajar?
  - Simpan Jadwal ke Tabel jadwal_rutin Status Aktif
  - Kirim Notifikasi Push dan Trigger Pembaruan Sesi

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-07_admin [" 🏊 Super Admin "]
        direction TB
        PB-07_admin_start(["🟢 Mulai"])
        PB-07_admin_select_sch["Buka Kalender Jadwal dan Pilih Komponen Pembelajaran"]
        PB-07_admin_in_jadwal[/"📄 Formulir Jadwal KBM Hari, Jam, Mapel, Tutor"/]
        PB-07_admin_out_conflict[/"📄 Peringatan Bentrok: Tutor atau Kelas Telah Terisi"/]
        PB-07_admin_publish_sch["Terbitkan Jadwal Rutin ke Kalender Akademik"]
        PB-07_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-07_tutor [" 🏊 Tutor "]
        direction TB
        PB-07_tutor_out_notice[/"📄 Notifikasi Penugasan Jadwal Mengajar Baru"/]
    end

    subgraph Lane_PB-07_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-07_system_chk_clash{"Apakah Ada Bentrok Jam dan Pengajar?"}
        PB-07_system_db_sch[("💾 Simpan Jadwal ke Tabel jadwal_rutin Status Aktif")]
        PB-07_system_push_assign["Kirim Notifikasi Push dan Trigger Pembaruan Sesi"]
    end

    PB-07_admin_start --> PB-07_admin_select_sch
    PB-07_admin_select_sch -- "Isi Data Agenda" --> PB-07_admin_in_jadwal
    PB-07_admin_in_jadwal -- "Cek Ketersediaan Waktu" --> PB-07_system_chk_clash
    PB-07_system_chk_clash -- "Ya Terdeteksi Tabrakan Jadwal" --> PB-07_admin_out_conflict
    PB-07_system_chk_clash -- "Tidak Bebas Bentrok" --> PB-07_system_db_sch
    PB-07_system_db_sch -- "Data Tersimpan" --> PB-07_admin_publish_sch
    PB-07_admin_publish_sch -- "Konfirmasi Penerbitan" --> PB-07_system_push_assign
    PB-07_system_push_assign -- "Kirim Notifikasi Tugas" --> PB-07_tutor_out_notice
    PB-07_admin_publish_sch -- "Jadwal Terbit" --> PB-07_admin_end
    PB-07_admin_out_conflict -- "Jadwal Bentrok" --> PB-07_admin_end
```

---

### 3.8. PB-08 Pengelolaan Jadwal Sesi Khusus & Reschedule
**Kode Proses:** `PB-08`  
**Halaman Draw.io:** `PB-08 Pengelolaan Jadwal Sesi Khusus & Reschedule`  
**Deskripsi Alur:** Alur pengajuan perubahan jam KBM oleh Tutor dengan verifikasi persetujuan Kepala Sekolah yang bermuara pada satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Tutor`**:
  - Buka Kalender Sesi KBM dan Pilih Sesi Diajukan
  - Formulir Permohonan Reschedule Tanggal dan Alasan
  - Notifikasi Persetujuan: Jadwal Sesi Baru Diterapkan
  - Pemberitahuan Penolakan: Jadwal Semula Tetap Berlaku
- **Lane `Kepala Sekolah`**:
  - Tinjau Alasan Reschedule dan Ketersediaan Murid
  - Apakah Reschedule Disetujui?
- **Lane `Sistem Presensi`**:
  - Simpan Permohonan ke Tabel jadwal_sesi Pending
  - Mutasi Tanggal KBM Baru dan Beri Notifikasi Murid
  - Set Status Ditolak dan Kembalikan Jadwal Semula

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-08_tutor [" 🏊 Tutor "]
        direction TB
        PB-08_tutor_start(["🟢 Mulai"])
        PB-08_tutor_req_reschedule["Buka Kalender Sesi KBM dan Pilih Sesi Diajukan"]
        PB-08_tutor_in_sesi[/"📄 Formulir Permohonan Reschedule Tanggal dan Alasan"/]
        PB-08_tutor_out_res_ok[/"📄 Notifikasi Persetujuan: Jadwal Sesi Baru Diterapkan"/]
        PB-08_tutor_out_res_no[/"📄 Pemberitahuan Penolakan: Jadwal Semula Tetap Berlaku"/]
        PB-08_tutor_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-08_kepsek [" 🏊 Kepala Sekolah "]
        direction TB
        PB-08_kepsek_review_sesi["Tinjau Alasan Reschedule dan Ketersediaan Murid"]
        PB-08_kepsek_decide_sesi{"Apakah Reschedule Disetujui?"}
    end

    subgraph Lane_PB-08_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-08_system_db_sesi_pending[("💾 Simpan Permohonan ke Tabel jadwal_sesi Pending")]
        PB-08_system_db_update_sesi[("💾 Mutasi Tanggal KBM Baru dan Beri Notifikasi Murid")]
        PB-08_system_db_reject_sesi["Set Status Ditolak dan Kembalikan Jadwal Semula"]
    end

    PB-08_tutor_start --> PB-08_tutor_req_reschedule
    PB-08_tutor_req_reschedule -- "Pilih Jadwal" --> PB-08_tutor_in_sesi
    PB-08_tutor_in_sesi -- "Kirim Pengajuan Form" --> PB-08_system_db_sesi_pending
    PB-08_system_db_sesi_pending -- "Notifikasi Pengajuan Masuk" --> PB-08_kepsek_review_sesi
    PB-08_kepsek_review_sesi -- "Evaluasi Keputusan" --> PB-08_kepsek_decide_sesi
    PB-08_kepsek_decide_sesi -- "Tidak Ditolak" --> PB-08_system_db_reject_sesi
    PB-08_kepsek_decide_sesi -- "Ya Disetujui" --> PB-08_system_db_update_sesi
    PB-08_system_db_update_sesi -- "Perbarui Kalender Sesi" --> PB-08_tutor_out_res_ok
    PB-08_system_db_reject_sesi -- "Kirim Alasan Penolakan" --> PB-08_tutor_out_res_no
    PB-08_tutor_out_res_ok -- "Reschedule Disetujui" --> PB-08_tutor_end
    PB-08_tutor_out_res_no -- "Reschedule Ditolak" --> PB-08_tutor_end
```

---

### 3.9. PB-09 Pengelolaan Jadwal Shift Kerja Magang
**Kode Proses:** `PB-09`  
**Halaman Draw.io:** `PB-09 Pengelolaan Jadwal Shift Kerja Magang`  
**Deskripsi Alur:** Alur penetapan jam kerja shift magang dengan validasi rentang waktu logis dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Menu Jadwal Shift dan Atur Jam Operasional Kerja
  - Parameter Jam Kerja Masuk, Pulang, Toleransi
  - Pesan Validasi Error: Jam Pulang Harus Setelah Jam Masuk
  - Simpan Jadwal Shift Aktif untuk Kelompok Magang
- **Lane `Magang`**:
  - Ketetapan Jam Kerja Harian pada Dashboard
- **Lane `Sistem Presensi`**:
  - Apakah Rentang Waktu Logis Mulai Lebih Awal?
  - Simpan Template ke Tabel jadwal_kerja
  - Tautkan Template ke Seluruh Akun Magang Terdaftar

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-09_admin [" 🏊 Super Admin "]
        direction TB
        PB-09_admin_start(["🟢 Mulai"])
        PB-09_admin_open_shift["Buka Menu Jadwal Shift dan Atur Jam Operasional Kerja"]
        PB-09_admin_in_shift[/"📄 Parameter Jam Kerja Masuk, Pulang, Toleransi"/]
        PB-09_admin_out_shift_err[/"📄 Pesan Validasi Error: Jam Pulang Harus Setelah Jam Masuk"/]
        PB-09_admin_save_shift["Simpan Jadwal Shift Aktif untuk Kelompok Magang"]
        PB-09_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-09_magang [" 🏊 Magang "]
        direction TB
        PB-09_magang_out_shift_view[/"📄 Ketetapan Jam Kerja Harian pada Dashboard"/]
    end

    subgraph Lane_PB-09_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-09_system_val_shift{"Apakah Rentang Waktu Logis Mulai Lebih Awal?"}
        PB-09_system_db_shift[("💾 Simpan Template ke Tabel jadwal_kerja")]
        PB-09_system_sync_shift["Tautkan Template ke Seluruh Akun Magang Terdaftar"]
    end

    PB-09_admin_start --> PB-09_admin_open_shift
    PB-09_admin_open_shift -- "Input Jam Kerja" --> PB-09_admin_in_shift
    PB-09_admin_in_shift -- "Validasi Parameter Shift" --> PB-09_system_val_shift
    PB-09_system_val_shift -- "Tidak Rentang Waktu Tak Valid" --> PB-09_admin_out_shift_err
    PB-09_system_val_shift -- "Ya Valid" --> PB-09_system_db_shift
    PB-09_system_db_shift -- "Data Tersimpan" --> PB-09_admin_save_shift
    PB-09_admin_save_shift -- "Terapkan Shift" --> PB-09_system_sync_shift
    PB-09_system_sync_shift -- "Publikasikan ke Dashboard" --> PB-09_magang_out_shift_view
    PB-09_admin_save_shift -- "Shift Diterapkan" --> PB-09_admin_end
    PB-09_admin_out_shift_err -- "Input Ditolak" --> PB-09_admin_end
```

---

### 3.10. PB-10 Presensi Masuk Tutor dan Murid
**Kode Proses:** `PB-10`  
**Halaman Draw.io:** `PB-10 Presensi Masuk Tutor dan Murid`  
**Deskripsi Alur:** Alur presensi kehadiran KBM dengan validasi ganda sensor/GPS dan radius geofence Haversine, dengan seluruh cabang bermuara pada satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Tutor`**:
  - Buka Aplikasi Presensi dan Pilih Sesi Jadwal KBM
  - Swafoto Bersama dan Titik Koordinat GPS
  - Notifikasi Sukses: Presensi KBM Tercatat
  - Peringatan Error: Izin Kamera atau GPS Ditolak
- **Lane `Murid`**:
  - Buka Portal Murid dan Konfirmasi Kehadiran
  - Data Presensi Mandiri dan Swafoto Murid
  - Status Hadir Terverifikasi di Dashboard Murid
- **Lane `Sistem Presensi`**:
  - Apakah Sensor Lengkap dan Sinyal GPS Akurat?
  - Hitung Jarak Haversine ke Titik Lokasi Pembelajaran
  - Apakah Berada Dalam Radius Geofence?
  - Simpan Foto dan Jam Mulai ke Tabel presensi

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-10_tutor [" 🏊 Tutor "]
        direction TB
        PB-10_tutor_start(["🟢 Mulai"])
        PB-10_tutor_open_app["Buka Aplikasi Presensi dan Pilih Sesi Jadwal KBM"]
        PB-10_tutor_in_data[/"📄 Swafoto Bersama dan Titik Koordinat GPS"/]
        PB-10_tutor_out_success[/"📄 Notifikasi Sukses: Presensi KBM Tercatat"/]
        PB-10_tutor_out_err_sensor[/"📄 Peringatan Error: Izin Kamera atau GPS Ditolak"/]
        PB-10_tutor_out_err_radius[/"📄 Peringatan Error: Di Luar Perimeter Geofence"/]
        PB-10_tutor_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-10_murid [" 🏊 Murid "]
        direction TB
        PB-10_murid_self_pres_task["Buka Portal Murid dan Konfirmasi Kehadiran"]
        PB-10_murid_in_self[/"📄 Data Presensi Mandiri dan Swafoto Murid"/]
        PB-10_murid_out_murid[/"📄 Status Hadir Terverifikasi di Dashboard Murid"/]
    end

    subgraph Lane_PB-10_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-10_system_val_sensor{"Apakah Sensor Lengkap dan Sinyal GPS Akurat?"}
        PB-10_system_calc_dist["Hitung Jarak Haversine ke Titik Lokasi Pembelajaran"]
        PB-10_system_chk_radius{"Apakah Berada Dalam Radius Geofence?"}
        PB-10_system_db_presensi[("💾 Simpan Foto dan Jam Mulai ke Tabel presensi")]
        PB-10_system_lock_sk["Kunci Nominal Tarif SK Honor dan Set Status Berlangsung"]
    end

    PB-10_tutor_start --> PB-10_tutor_open_app
    PB-10_tutor_open_app -- "Ambil Foto & GPS" --> PB-10_tutor_in_data
    PB-10_tutor_open_app -- "Jika Moda Mandiri" --> PB-10_murid_self_pres_task
    PB-10_murid_self_pres_task -- "Ambil Swafoto" --> PB-10_murid_in_self
    PB-10_tutor_in_data -- "Kirim Koordinat & Swafoto" --> PB-10_system_val_sensor
    PB-10_murid_in_self -- "Kirim Presensi Mandiri" --> PB-10_system_val_sensor
    PB-10_system_val_sensor -- "Tidak Sensor Tidak Valid" --> PB-10_tutor_out_err_sensor
    PB-10_system_val_sensor -- "Ya Sensor & GPS Valid" --> PB-10_system_calc_dist
    PB-10_system_calc_dist --> PB-10_system_chk_radius
    PB-10_system_chk_radius -- "Tidak Di Luar Perimeter" --> PB-10_tutor_out_err_radius
    PB-10_system_chk_radius -- "Ya Dalam Radius" --> PB-10_system_db_presensi
    PB-10_system_db_presensi -- "Catat Timestamp WIB" --> PB-10_system_lock_sk
    PB-10_system_lock_sk -- "Kirim Konfirmasi Sukses" --> PB-10_tutor_out_success
    PB-10_system_lock_sk -- "Perbarui Status Kehadiran" --> PB-10_murid_out_murid
    PB-10_tutor_out_success -- "Presensi Tercatat" --> PB-10_tutor_end
    PB-10_tutor_out_err_sensor -- "Presensi Gagal Sensor" --> PB-10_tutor_end
    PB-10_tutor_out_err_radius -- "Presensi Gagal Radius" --> PB-10_tutor_end
```

---

### 3.11. PB-11 Presensi Masuk Karyawan Magang
**Kode Proses:** `PB-11`  
**Halaman Draw.io:** `PB-11 Presensi Masuk Karyawan Magang`  
**Deskripsi Alur:** Alur clock-in magang dengan evaluasi ketat batas radius 100m dari kampus dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Magang`**:
  - Buka Menu Presensi Magang dan Akses Kamera Wajah
  - Swafoto Wajah Magang dan Koordinat GPS Ponsel
  - Konfirmasi Kehadiran: Masuk Kerja Tercatat
  - Peringatan Penolakan: Di Luar Radius 100m Kampus
- **Lane `Sistem Presensi`**:
  - Hitung Jarak ke Kampus Pikat dengan Haversine
  - Apakah Jarak Kurang Dari atau Sama Dengan 100m?
  - Bandingkan Jam Hadir vs Shift untuk Flag Terlambat
  - Simpan ke presensi_karyawan Jam Masuk dan Foto

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-11_magang [" 🏊 Magang "]
        direction TB
        PB-11_magang_start(["🟢 Mulai"])
        PB-11_magang_open_cam["Buka Menu Presensi Magang dan Akses Kamera Wajah"]
        PB-11_magang_in_magang[/"📄 Swafoto Wajah Magang dan Koordinat GPS Ponsel"/]
        PB-11_magang_out_ok[/"📄 Konfirmasi Kehadiran: Masuk Kerja Tercatat"/]
        PB-11_magang_out_err[/"📄 Peringatan Penolakan: Di Luar Radius 100m Kampus"/]
        PB-11_magang_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-11_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-11_system_calc_radius["Hitung Jarak ke Kampus Pikat dengan Haversine"]
        PB-11_system_chk_100m{"Apakah Jarak Kurang Dari atau Sama Dengan 100m?"}
        PB-11_system_chk_late["Bandingkan Jam Hadir vs Shift untuk Flag Terlambat"]
        PB-11_system_db_magang[("💾 Simpan ke presensi_karyawan Jam Masuk dan Foto")]
    end

    PB-11_magang_start --> PB-11_magang_open_cam
    PB-11_magang_open_cam -- "Ambil Foto" --> PB-11_magang_in_magang
    PB-11_magang_in_magang -- "Kirim Koordinat & Foto" --> PB-11_system_calc_radius
    PB-11_system_calc_radius --> PB-11_system_chk_100m
    PB-11_system_chk_100m -- "Tidak Jarak Lebih Dari 100m" --> PB-11_magang_out_err
    PB-11_system_chk_100m -- "Ya Dalam Radius 100m" --> PB-11_system_chk_late
    PB-11_system_chk_late -- "Evaluasi Toleransi Terlambat" --> PB-11_system_db_magang
    PB-11_system_db_magang -- "Rekam Kehadiran Resmi" --> PB-11_magang_out_ok
    PB-11_magang_out_ok -- "Masuk Kerja" --> PB-11_magang_end
    PB-11_magang_out_err -- "Clock-In Ditolak" --> PB-11_magang_end
```

---

### 3.12. PB-12 Presensi Masuk Admin dan Kepsek
**Kode Proses:** `PB-12`  
**Halaman Draw.io:** `PB-12 Presensi Masuk Admin dan Kepsek`  
**Deskripsi Alur:** Alur clock-in pimpinan dengan perekaman koordinat riil dan dispensasi bypass radius dinas luar menuju satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Modul Presensi Pimpinan dan Ambil Swafoto
  - Swafoto dan Titik GPS Dinas Luar Admin
  - Presensi Admin Disimpan
- **Lane `Kepala Sekolah`**:
  - Buka Modul Presensi Pimpinan dan Ambil Swafoto
  - Swafoto dan Titik GPS Dinas Luar Kepsek
  - Presensi Kepsek Disimpan
- **Lane `Sistem Presensi`**:
  - Apakah Terverifikasi Peran Pimpinan?
  - Terapkan Kebijakan Bebas Radius dan Catat Koordinat
  - Simpan ke presensi_karyawan Jam Masuk dan Foto

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-12_admin [" 🏊 Super Admin "]
        direction TB
        PB-12_admin_start(["🟢 Mulai"])
        PB-12_admin_open_admin_pres["Buka Modul Presensi Pimpinan dan Ambil Swafoto"]
        PB-12_admin_in_admin[/"📄 Swafoto dan Titik GPS Dinas Luar Admin"/]
        PB-12_admin_out_admin_ok[/"📄 Presensi Admin Disimpan"/]
        PB-12_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-12_kepsek [" 🏊 Kepala Sekolah "]
        direction TB
        PB-12_kepsek_open_kepsek_pres["Buka Modul Presensi Pimpinan dan Ambil Swafoto"]
        PB-12_kepsek_in_kepsek[/"📄 Swafoto dan Titik GPS Dinas Luar Kepsek"/]
        PB-12_kepsek_out_kepsek_ok[/"📄 Presensi Kepsek Disimpan"/]
    end

    subgraph Lane_PB-12_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-12_system_chk_role_lead{"Apakah Terverifikasi Peran Pimpinan?"}
        PB-12_system_bypass_radius["Terapkan Kebijakan Bebas Radius dan Catat Koordinat"]
        PB-12_system_db_lead[("💾 Simpan ke presensi_karyawan Jam Masuk dan Foto")]
    end

    PB-12_admin_start --> PB-12_admin_open_admin_pres
    PB-12_admin_open_admin_pres -- "Ambil Foto" --> PB-12_admin_in_admin
    PB-12_admin_in_admin -- "Kirim Presensi Admin" --> PB-12_system_chk_role_lead
    PB-12_kepsek_open_kepsek_pres -- "Ambil Foto" --> PB-12_kepsek_in_kepsek
    PB-12_kepsek_in_kepsek -- "Kirim Presensi Kepsek" --> PB-12_system_chk_role_lead
    PB-12_system_chk_role_lead -- "Ya Terverifikasi Pimpinan" --> PB-12_system_bypass_radius
    PB-12_system_chk_role_lead -- "Tidak Akses Ditolak" --> PB-12_admin_out_admin_ok
    PB-12_system_bypass_radius -- "Catat Lokasi Dinas Riil" --> PB-12_system_db_lead
    PB-12_system_db_lead -- "Status Admin Hadir" --> PB-12_admin_out_admin_ok
    PB-12_system_db_lead -- "Status Kepsek Hadir" --> PB-12_kepsek_out_kepsek_ok
    PB-12_admin_out_admin_ok -- "Kehadiran Tercatat" --> PB-12_admin_end
    PB-12_kepsek_out_kepsek_ok -- "Kehadiran Tercatat" --> PB-12_admin_end
```

---

### 3.13. PB-13 Presensi Keluar Pembelajaran Tutor
**Kode Proses:** `PB-13`  
**Halaman Draw.io:** `PB-13 Presensi Keluar Pembelajaran Tutor`  
**Deskripsi Alur:** Alur clock-out KBM dengan evaluasi kelayakan durasi bimbingan, swafoto akhir, dan penguncian honor SK menuju satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Tutor`**:
  - Buka Formulir Presensi Keluar untuk Akhiri KBM
  - Form Terkunci: Menunggu Syarat Durasi Tercapai
  - Swafoto Penutupan KBM dan Titik Koordinat Pulang
  - Notifikasi KBM Selesai dan Rekap Jam Honor Ditambah
- **Lane `Sistem Presensi`**:
  - Apakah Waktu Cukup 80 Persen Durasi atau 10 Menit Selesai?
  - Simpan Foto dan Jam Selesai ke Tabel presensi
  - Kunci Akumulasi Honor SK dan Tutup Sesi Belajar

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-13_tutor [" 🏊 Tutor "]
        direction TB
        PB-13_tutor_start(["🟢 Mulai: KBM Berjalan"])
        PB-13_tutor_open_out["Buka Formulir Presensi Keluar untuk Akhiri KBM"]
        PB-13_tutor_wait_time["Form Terkunci: Menunggu Syarat Durasi Tercapai"]
        PB-13_tutor_in_photo_out[/"📄 Swafoto Penutupan KBM dan Titik Koordinat Pulang"/]
        PB-13_tutor_out_done[/"📄 Notifikasi KBM Selesai dan Rekap Jam Honor Ditambah"/]
        PB-13_tutor_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-13_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-13_system_eval_kbm{"Apakah Waktu Cukup 80 Persen Durasi atau 10 Menit Selesai?"}
        PB-13_system_db_out[("💾 Simpan Foto dan Jam Selesai ke Tabel presensi")]
        PB-13_system_finalize_sk["Kunci Akumulasi Honor SK dan Tutup Sesi Belajar"]
    end

    PB-13_tutor_start --> PB-13_tutor_open_out
    PB-13_tutor_open_out -- "Evaluasi Syarat Keluar" --> PB-13_system_eval_kbm
    PB-13_system_eval_kbm -- "Tidak Durasi Masih Kurang" --> PB-13_tutor_wait_time
    PB-13_tutor_wait_time -- "Countdown Timer Selesai" --> PB-13_tutor_open_out
    PB-13_system_eval_kbm -- "Ya Memenuhi Syarat Waktu" --> PB-13_tutor_in_photo_out
    PB-13_tutor_in_photo_out -- "Kirim Bukti Penutupan KBM" --> PB-13_system_db_out
    PB-13_system_db_out -- "Hitung Durasi Efektif" --> PB-13_system_finalize_sk
    PB-13_system_finalize_sk -- "Konfirmasi Kehadiran Penuh" --> PB-13_tutor_out_done
    PB-13_tutor_out_done -- "Sesi KBM Tuntas" --> PB-13_tutor_end
```

---

### 3.14. PB-14 Presensi Keluar Karyawan Magang
**Kode Proses:** `PB-14`  
**Halaman Draw.io:** `PB-14 Presensi Keluar Karyawan Magang`  
**Deskripsi Alur:** Alur clock-out magang dengan evaluasi jam selesai shift harian dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Magang`**:
  - Buka Menu Clock-Out Magang dan Ambil Swafoto
  - Swafoto Kepulangan Magang dan Koordinat Lokasi
  - Peringatan: Belum Mencapai Jam Selesai Shift Harian
  - Konfirmasi Pulang Kerja dan Statistik Jam Kerja
- **Lane `Sistem Presensi`**:
  - Apakah Jam Sekarang Sudah Melewati Selesai Shift?
  - Update jam_keluar dan foto_keluar di presensi_karyawan
  - Hitung Selisih Jam Kerja Harian dan Catat Selesai

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-14_magang [" 🏊 Magang "]
        direction TB
        PB-14_magang_start(["🟢 Mulai: Selesai Tugas"])
        PB-14_magang_open_out_magang["Buka Menu Clock-Out Magang dan Ambil Swafoto"]
        PB-14_magang_in_photo_pulang[/"📄 Swafoto Kepulangan Magang dan Koordinat Lokasi"/]
        PB-14_magang_out_early[/"📄 Peringatan: Belum Mencapai Jam Selesai Shift Harian"/]
        PB-14_magang_out_magang_ok[/"📄 Konfirmasi Pulang Kerja dan Statistik Jam Kerja"/]
        PB-14_magang_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-14_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-14_system_chk_shift_end{"Apakah Jam Sekarang Sudah Melewati Selesai Shift?"}
        PB-14_system_db_magang_out[("💾 Update jam_keluar dan foto_keluar di presensi_karyawan")]
        PB-14_system_calc_work_hours["Hitung Selisih Jam Kerja Harian dan Catat Selesai"]
    end

    PB-14_magang_start --> PB-14_magang_open_out_magang
    PB-14_magang_open_out_magang -- "Ambil Foto" --> PB-14_magang_in_photo_pulang
    PB-14_magang_in_photo_pulang -- "Cek Ketetapan Jam Shift" --> PB-14_system_chk_shift_end
    PB-14_system_chk_shift_end -- "Tidak Terlalu Cepat Keluar" --> PB-14_magang_out_early
    PB-14_magang_out_early -- "Tunggu Waktu Pulang" --> PB-14_magang_open_out_magang
    PB-14_system_chk_shift_end -- "Ya Memenuhi Jam Shift" --> PB-14_system_db_magang_out
    PB-14_system_db_magang_out -- "Simpan Waktu Keluar" --> PB-14_system_calc_work_hours
    PB-14_system_calc_work_hours -- "Rekapitulasi Jam Kerja" --> PB-14_magang_out_magang_ok
    PB-14_magang_out_magang_ok -- "Shift Tuntas" --> PB-14_magang_end
```

---

### 3.15. PB-15 Presensi Keluar Admin dan Kepsek
**Kode Proses:** `PB-15`  
**Halaman Draw.io:** `PB-15 Presensi Keluar Admin dan Kepsek`  
**Deskripsi Alur:** Alur checkout instan tanpa batasan waktu tunggu bagi pimpinan operasional PKBM menuju satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Modul Checkout Pimpinan dan Ambil Foto
  - Swafoto Penutup Tugas dan Koordinat Checkout Admin
  - Konfirmasi Selesai Tugas Harian Admin
- **Lane `Kepala Sekolah`**:
  - Buka Modul Checkout Pimpinan dan Ambil Foto
  - Swafoto Penutup Tugas dan Koordinat Checkout Kepsek
  - Konfirmasi Selesai Tugas Harian Kepsek
- **Lane `Sistem Presensi`**:
  - Proses Instant Checkout Tanpa Batasan Countdown
  - Perbarui jam_keluar dan foto_keluar di presensi_karyawan

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-15_admin [" 🏊 Super Admin "]
        direction TB
        PB-15_admin_start(["🟢 Mulai"])
        PB-15_admin_open_chkout["Buka Modul Checkout Pimpinan dan Ambil Foto"]
        PB-15_admin_in_photo_lead[/"📄 Swafoto Penutup Tugas dan Koordinat Checkout Admin"/]
        PB-15_admin_out_chkout_ok[/"📄 Konfirmasi Selesai Tugas Harian Admin"/]
        PB-15_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-15_kepsek [" 🏊 Kepala Sekolah "]
        direction TB
        PB-15_kepsek_open_chkout_kepsek["Buka Modul Checkout Pimpinan dan Ambil Foto"]
        PB-15_kepsek_in_photo_kepsek[/"📄 Swafoto Penutup Tugas dan Koordinat Checkout Kepsek"/]
        PB-15_kepsek_out_chkout_kepsek_ok[/"📄 Konfirmasi Selesai Tugas Harian Kepsek"/]
    end

    subgraph Lane_PB-15_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-15_system_instant_val["Proses Instant Checkout Tanpa Batasan Countdown"]
        PB-15_system_db_lead_out[("💾 Perbarui jam_keluar dan foto_keluar di presensi_karyawan")]
    end

    PB-15_admin_start --> PB-15_admin_open_chkout
    PB-15_admin_open_chkout -- "Ambil Foto" --> PB-15_admin_in_photo_lead
    PB-15_admin_in_photo_lead -- "Eksekusi Permintaan" --> PB-15_system_instant_val
    PB-15_kepsek_open_chkout_kepsek -- "Ambil Foto" --> PB-15_kepsek_in_photo_kepsek
    PB-15_kepsek_in_photo_kepsek -- "Eksekusi Permintaan" --> PB-15_system_instant_val
    PB-15_system_instant_val -- "Mutasi Basis Data" --> PB-15_system_db_lead_out
    PB-15_system_db_lead_out -- "Tampilkan Notifikasi" --> PB-15_admin_out_chkout_ok
    PB-15_system_db_lead_out -- "Tampilkan Notifikasi" --> PB-15_kepsek_out_chkout_kepsek_ok
    PB-15_admin_out_chkout_ok -- "Checkout Berhasil" --> PB-15_admin_end
    PB-15_kepsek_out_chkout_kepsek_ok -- "Checkout Berhasil" --> PB-15_admin_end
```

---

### 3.16. PB-16 Pengajuan dan Verifikasi Izin Sakit
**Kode Proses:** `PB-16`  
**Halaman Draw.io:** `PB-16 Pengajuan dan Verifikasi Izin Sakit`  
**Deskripsi Alur:** Alur pengajuan izin atau sakit dengan lampiran dokumen bukti medis oleh Tutor, peninjauan oleh Kepala Sekolah, dengan percabangan terpisah yang bermuara pada satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Tutor`**:
  - Buka Menu Pengajuan Izin dan Pilih Tanggal
  - Formulir Permohonan Izin dan Berkas Surat Dokter
  - Notifikasi Disetujui: Status Presensi Izin Sakit
  - Notifikasi Ditolak: Permohonan Izin Tidak Sah
- **Lane `Kepala Sekolah`**:
  - Buka Menu Pengajuan Izin dan Periksa Surat
  - Apakah Dokumen Sah dan Permohonan Disetujui?
- **Lane `Sistem Presensi`**:
  - Simpan ke pengajuan_izin_sakits Status Pending
  - Set Status Disetujui dan Mutasikan Baris Presensi
  - Set Status Ditolak dan Simpan Catatan Penolakan

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-16_tutor [" 🏊 Tutor "]
        direction TB
        PB-16_tutor_start(["🟢 Mulai"])
        PB-16_tutor_fill_izin["Buka Menu Pengajuan Izin dan Pilih Tanggal"]
        PB-16_tutor_in_berkas[/"📄 Formulir Permohonan Izin dan Berkas Surat Dokter"/]
        PB-16_tutor_out_approved[/"📄 Notifikasi Disetujui: Status Presensi Izin Sakit"/]
        PB-16_tutor_out_rejected[/"📄 Notifikasi Ditolak: Permohonan Izin Tidak Sah"/]
        PB-16_tutor_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-16_kepsek [" 🏊 Kepala Sekolah "]
        direction TB
        PB-16_kepsek_open_inbox["Buka Menu Pengajuan Izin dan Periksa Surat"]
        PB-16_kepsek_decide_izin{"Apakah Dokumen Sah dan Permohonan Disetujui?"}
    end

    subgraph Lane_PB-16_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-16_system_db_izin_pending[("💾 Simpan ke pengajuan_izin_sakits Status Pending")]
        PB-16_system_db_approve_izin[("💾 Set Status Disetujui dan Mutasikan Baris Presensi")]
        PB-16_system_db_reject_izin[("💾 Set Status Ditolak dan Simpan Catatan Penolakan")]
    end

    PB-16_tutor_start --> PB-16_tutor_fill_izin
    PB-16_tutor_fill_izin -- "Unggah Surat" --> PB-16_tutor_in_berkas
    PB-16_tutor_in_berkas -- "Kirim Berkas Pengajuan" --> PB-16_system_db_izin_pending
    PB-16_system_db_izin_pending -- "Notifikasi Masuk" --> PB-16_kepsek_open_inbox
    PB-16_kepsek_open_inbox -- "Verifikasi Berkas Surat" --> PB-16_kepsek_decide_izin
    PB-16_kepsek_decide_izin -- "Tidak Permohonan Ditolak" --> PB-16_system_db_reject_izin
    PB-16_kepsek_decide_izin -- "Ya Permohonan Disetujui" --> PB-16_system_db_approve_izin
    PB-16_system_db_approve_izin -- "Kirimkan Notifikasi Persetujuan" --> PB-16_tutor_out_approved
    PB-16_system_db_reject_izin -- "Kirimkan Notifikasi Penolakan" --> PB-16_tutor_out_rejected
    PB-16_tutor_out_approved -- "Izin Disetujui" --> PB-16_tutor_end
    PB-16_tutor_out_rejected -- "Izin Ditolak" --> PB-16_tutor_end
```

---

### 3.17. PB-17 Pengajuan & Verifikasi Lupa Lapor (Tutor & Magang)
**Kode Proses:** `PB-17`  
**Halaman Draw.io:** `PB-17 Pengajuan & Verifikasi Lupa Lapor`  
**Deskripsi Alur:** Alur pengajuan kehadiran retroaktif oleh Tutor atau Mahasiswa Magang akibat kendala teknis atau kelupaan checkout (alasan minimal 10 karakter), aksi langsung koreksi jam pulang oleh Super Admin, serta peninjauan berkewenangan ganda (*Dual-Authority Review*) oleh Super Admin atau Kepala Sekolah yang bermuara pada satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Tutor`**:
  - Buka Menu Lupa Lapor dan Pilih Sesi KBM
  - Data Form Lupa Lapor dan Alasan Minimal 10 Karakter
  - Notifikasi Disetujui: Presensi Resmi Disahkan
  - Notifikasi Ditolak: Sesi KBM Dihitung Absen
- **Lane `Magang`**:
  - Buka Formulir Lupa Lapor Magang dan Isi Jam Pulang
  - Form Alasan dan Unggah Foto Bukti Aktivitas
  - Notifikasi Kehadiran Magang Terverifikasi
- **Lane `Super Admin`**:
  - Akses Menu Kelola Lupa Lapor atau Presensi Magang
  - Lakukan Aksi Koreksi Jam Pulang Langsung atau Berikan Keputusan Verifikasi
- **Lane `Kepala Sekolah`**:
  - Akses Menu Lupa Lapor dan Tinjau Klarifikasi KBM
  - Tinjau Klarifikasi Akademik dan Berikan Keputusan Verifikasi
- **Lane `Sistem Presensi`**:
  - Simpan ke pengajuan_lupa_lapor Status Pending
  - Set Disetujui, Upsert Presensi KBM atau Presensi Karyawan
  - Set Ditolak dan Catat Alasan Penolakan

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-17_tutor [" 🏊 Tutor "]
        direction TB
        PB-17_tutor_start(["🟢 Mulai"])
        PB-17_tutor_fill_lupa["Buka Menu Lupa Lapor dan Pilih Sesi KBM"]
        PB-17_tutor_in_lupa[/"📄 Data Form Lupa Lapor dan Alasan Minimal 10 Karakter"/]
        PB-17_tutor_out_lupa_ok[/"📄 Notifikasi Disetujui: Presensi Resmi Disahkan"/]
        PB-17_tutor_out_lupa_no[/"📄 Notifikasi Ditolak: Sesi KBM Dihitung Absen"/]
        PB-17_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-17_magang [" 🏊 Magang "]
        direction TB
        PB-17_magang_start(["🟢 Mulai"])
        PB-17_magang_fill_lupa["Buka Formulir Lupa Lapor Magang dan Isi Jam Pulang"]
        PB-17_magang_in_lupa[/"📄 Form Alasan dan Unggah Foto Bukti Aktivitas"/]
        PB-17_magang_out_ok[/"📄 Notifikasi: Jam Presensi Magang Terverifikasi"/]
    end

    subgraph Lane_PB-17_admin [" 🏊 Super Admin "]
        direction TB
        PB-17_admin_review_lupa["Akses Menu Kelola Lupa Lapor atau Presensi Magang"]
        PB-17_admin_direct_koreksi{"Aksi Verifikasi atau Koreksi Langsung?"}
        PB-17_admin_decide_lupa{"Apakah Disetujui Super Admin?"}
    end

    subgraph Lane_PB-17_kepsek [" 🏊 Kepala Sekolah "]
        direction TB
        PB-17_kepsek_review_lupa["Akses Menu Lupa Lapor dan Tinjau Klarifikasi KBM"]
        PB-17_kepsek_decide_lupa{"Apakah Disetujui Kepala Sekolah?"}
    end

    subgraph Lane_PB-17_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-17_system_db_lupa_pending[("💾 Simpan ke pengajuan_lupa_lapor Status Pending")]
        PB-17_system_upsert_presensi[("💾 Set Disetujui, Upsert Presensi KBM atau Jam Pulang Magang")]
        PB-17_system_reject_lupa[("💾 Set Ditolak dan Catat Alasan Penolakan")]
    end

    PB-17_tutor_start --> PB-17_tutor_fill_lupa
    PB-17_tutor_fill_lupa -- "Tulis Klarifikasi" --> PB-17_tutor_in_lupa
    PB-17_tutor_in_lupa -- "Kirimkan Formulir Lupa Lapor" --> PB-17_system_db_lupa_pending

    PB-17_magang_start --> PB-17_magang_fill_lupa
    PB-17_magang_fill_lupa -- "Isi Jam Pulang dan Alasan" --> PB-17_magang_in_lupa
    PB-17_magang_in_lupa -- "Kirim Pengajuan Magang" --> PB-17_system_db_lupa_pending

    PB-17_system_db_lupa_pending -- "Notifikasi Masuk ke Admin" --> PB-17_admin_review_lupa
    PB-17_system_db_lupa_pending -- "Notifikasi Masuk ke Kepsek" --> PB-17_kepsek_review_lupa

    PB-17_admin_review_lupa --> PB-17_admin_direct_koreksi
    PB-17_admin_direct_koreksi -- "Koreksi Langsung di Presensi Magang" --> PB-17_system_upsert_presensi
    PB-17_admin_direct_koreksi -- "Tinjau Berkas Pengajuan" --> PB-17_admin_decide_lupa

    PB-17_kepsek_review_lupa -- "Verifikasi KBM Lapangan" --> PB-17_kepsek_decide_lupa

    PB-17_admin_decide_lupa -- "Ya Disetujui" --> PB-17_system_upsert_presensi
    PB-17_admin_decide_lupa -- "Tidak Ditolak" --> PB-17_system_reject_lupa
    PB-17_kepsek_decide_lupa -- "Ya Disetujui" --> PB-17_system_upsert_presensi
    PB-17_kepsek_decide_lupa -- "Tidak Ditolak" --> PB-17_system_reject_lupa

    PB-17_system_upsert_presensi -- "Hasil Disetujui Tutor" --> PB-17_tutor_out_lupa_ok
    PB-17_system_upsert_presensi -- "Hasil Disetujui Magang" --> PB-17_magang_out_ok
    PB-17_system_reject_lupa -- "Kirim Hasil Penolakan" --> PB-17_tutor_out_lupa_no

    PB-17_tutor_out_lupa_ok --> PB-17_end
    PB-17_tutor_out_lupa_no --> PB-17_end
    PB-17_magang_out_ok --> PB-17_end
```

---

### 3.18. PB-18 Monitoring Kehadiran Real-Time
**Kode Proses:** `PB-18`  
**Halaman Draw.io:** `PB-18 Monitoring Kehadiran Real-Time`  
**Deskripsi Alur:** Alur pemantauan live kehadiran harian dengan deteksi anomali keterlambatan/lokasi dan satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Kepala Sekolah`**:
  - Buka Papan Monitoring Presensi dan Tentukan Parameter
  - Filter Pemantauan Tanggal, Sesi dan Peran
  - Apakah Ditemukan Anomali Presensi?
  - Hubungi Pengguna Bersangkutan dan Beri Peringatan
- **Lane `Sistem Presensi`**:
  - Agregasikan Transaksi Masuk dan Keluar Hari Ini
  - Visual Peta Titik GPS dan Widget Metrik Kehadiran

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-18_kepsek [" 🏊 Kepala Sekolah "]
        direction TB
        PB-18_kepsek_start(["🟢 Mulai"])
        PB-18_kepsek_open_mon["Buka Papan Monitoring Presensi dan Tentukan Parameter"]
        PB-18_kepsek_in_filter[/"📄 Filter Pemantauan Tanggal, Sesi dan Peran"/]
        PB-18_kepsek_inspect_anom{"Apakah Ditemukan Anomali Presensi?"}
        PB-18_kepsek_follow_up["Hubungi Pengguna Bersangkutan dan Beri Peringatan"]
        PB-18_kepsek_normal_mon["Kehadiran Berjalan Tertib dan Statistik Normal"]
        PB-18_kepsek_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-18_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-18_system_load_live["Agregasikan Transaksi Masuk dan Keluar Hari Ini"]
        PB-18_system_out_render[/"📄 Visual Peta Titik GPS dan Widget Metrik Kehadiran"/]
    end

    PB-18_kepsek_start --> PB-18_kepsek_open_mon
    PB-18_kepsek_open_mon -- "Pilih Filter" --> PB-18_kepsek_in_filter
    PB-18_kepsek_in_filter -- "Request Data Real-Time" --> PB-18_system_load_live
    PB-18_system_load_live -- "Kalkulasi Statistik" --> PB-18_system_out_render
    PB-18_system_out_render -- "Visualisasikan Peta & Metrik" --> PB-18_kepsek_inspect_anom
    PB-18_kepsek_inspect_anom -- "Ya Terdeteksi Anomali" --> PB-18_kepsek_follow_up
    PB-18_kepsek_inspect_anom -- "Tidak Semua Wajar" --> PB-18_kepsek_normal_mon
    PB-18_kepsek_follow_up -- "Anomali Ditindak" --> PB-18_kepsek_end
    PB-18_kepsek_normal_mon -- "Monitoring Normal" --> PB-18_kepsek_end
```

---

### 3.19. PB-19 Rekapitulasi Laporan & Ekspor Berkas
**Kode Proses:** `PB-19`  
**Halaman Draw.io:** `PB-19 Rekapitulasi Laporan & Ekspor Berkas`  
**Deskripsi Alur:** Alur penyaringan laporan presensi dengan opsi pemilihan format ekspor (Excel atau PDF) menuju satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Modul Laporan Presensi dan Tentukan Rekapitulasi
  - Kriteria Filter Laporan Tanggal, Peran, Kelas, Status
  - Format Berkas yang Dipilih?
  - Berkas Spreadsheet Excel Laporan Rekapitulasi
- **Lane `Sistem Presensi`**:
  - Query Rekapitulasi Data dan Hitung Persentase Kehadiran
  - Render File Excel Menggunakan Laravel Excel Export
  - Generate Dokumen PDF Melalui DomPDF Streaming

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-19_admin [" 🏊 Super Admin "]
        direction TB
        PB-19_admin_start(["🟢 Mulai"])
        PB-19_admin_open_report["Buka Modul Laporan Presensi dan Tentukan Rekapitulasi"]
        PB-19_admin_in_filter_rep[/"📄 Kriteria Filter Laporan Tanggal, Peran, Kelas, Status"/]
        PB-19_admin_choose_fmt_gate{"Format Berkas yang Dipilih?"}
        PB-19_admin_out_excel[/"📄 Berkas Spreadsheet Excel Laporan Rekapitulasi"/]
        PB-19_admin_out_pdf[/"📄 Dokumen Cetak Resmi PDF Presensi Berkop Lembaga"/]
        PB-19_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-19_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-19_system_query_rep["Query Rekapitulasi Data dan Hitung Persentase Kehadiran"]
        PB-19_system_gen_excel["Render File Excel Menggunakan Laravel Excel Export"]
        PB-19_system_gen_pdf["Generate Dokumen PDF Melalui DomPDF Streaming"]
    end

    PB-19_admin_start --> PB-19_admin_open_report
    PB-19_admin_open_report -- "Tentukan Filter" --> PB-19_admin_in_filter_rep
    PB-19_admin_in_filter_rep -- "Kirim Parameter Filter" --> PB-19_system_query_rep
    PB-19_system_query_rep -- "Sajikan Pratinjau Tabel" --> PB-19_admin_choose_fmt_gate
    PB-19_admin_choose_fmt_gate -- "Pilihan: Excel Ekspor Spreadsheet" --> PB-19_system_gen_excel
    PB-19_admin_choose_fmt_gate -- "Pilihan: PDF Cetak Dokumen" --> PB-19_system_gen_pdf
    PB-19_system_gen_excel -- "Kirim Stream Berkas Excel" --> PB-19_admin_out_excel
    PB-19_system_gen_pdf -- "Kirim Stream Berkas PDF" --> PB-19_admin_out_pdf
    PB-19_admin_out_excel -- "File Excel Tersimpan" --> PB-19_admin_end
    PB-19_admin_out_pdf -- "File PDF Tersimpan" --> PB-19_admin_end
```

---

### 3.20. PB-20 Penggajian Tutor (Payroll SK)
**Kode Proses:** `PB-20`  
**Halaman Draw.io:** `PB-20 Penggajian Tutor (Payroll SK)`  
**Deskripsi Alur:** Alur penggajian tutor diawali dari Super Admin yang memilih periode bulan secara vertikal ke bawah di swimlane admin, diproses oleh sistem (mengakumulasikan sesi KBM hadir berbasis `kode_pertemuan`, menerapkan aturan dinamis Tarif Flat Per Pertemuan `is_flat_pertemuan` untuk sesi multi-murid dalam 1 baris rincian pertemuan atau tarif kelipatan rombel sesuai SK), disahkan oleh Kepala Sekolah, dan bermuara pada satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Menu Penggajian dan Pilih Periode Bulan
  - Data Parameter Periode dan Tarif SK Yayasan
  - Tinjau Draf Rekapitulasi Honor Tutor Bulanan
  - Teruskan Draf Penggajian ke Kepala Sekolah
- **Lane `Kepala Sekolah`**:
  - Tinjau Alokasi Dana dan Kesesuaian Jam KBM
  - Apakah Draf Payroll Disahkan?
- **Lane `Tutor`**:
  - Akses Halaman Payroll dan Unduh Slip Gaji Digital
  - Dokumen Slip Gaji Resmi Format PDF
- **Lane `Sistem Presensi`**:
  - Akumulasikan Sesi KBM Hadir dan Kalikan Tarif SK
  - Kunci Data Penggajian Bulanan dan Terbitkan Slip

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-20_admin [" 🏊 Super Admin "]
        direction TB
        PB-20_admin_start(["🟢 Mulai"])
        PB-20_admin_select_period["Buka Menu Penggajian dan Pilih Periode Bulan"]
        PB-20_admin_in_param[/"📄 Data Parameter Periode dan Tarif SK Yayasan"/]
        PB-20_admin_review_draft["Tinjau Draf Rekapitulasi Honor Tutor Bulanan"]
        PB-20_admin_forward_kepsek["Teruskan Draf Penggajian ke Kepala Sekolah"]
        PB-20_admin_revise_payroll["Terima Catatan Revisi dan Sesuaikan Parameter Honor"]
    end

    subgraph Lane_PB-20_kepsek [" 🏊 Kepala Sekolah "]
        direction TB
        PB-20_kepsek_review_kepsek["Tinjau Alokasi Dana dan Kesesuaian Jam KBM"]
        PB-20_kepsek_decide_payroll{"Apakah Draf Payroll Disahkan?"}
    end

    subgraph Lane_PB-20_tutor [" 🏊 Tutor "]
        direction TB
        PB-20_tutor_view_slip["Akses Halaman Payroll dan Unduh Slip Gaji Digital"]
        PB-20_tutor_out_slip[/"📄 Dokumen Slip Gaji Resmi Format PDF"/]
        PB-20_tutor_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-20_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-20_system_calc_hours["Akumulasikan Sesi KBM Hadir dan Kalikan Tarif SK"]
        PB-20_system_lock_payroll[("💾 Kunci Data Penggajian Bulanan dan Terbitkan Slip")]
    end

    PB-20_admin_start --> PB-20_admin_select_period
    PB-20_admin_select_period -- "Tetapkan Bulan" --> PB-20_admin_in_param
    PB-20_admin_in_param -- "Kirim Parameter" --> PB-20_system_calc_hours
    PB-20_system_calc_hours -- "Sajikan Perhitungan Sistem" --> PB-20_admin_review_draft
    PB-20_admin_review_draft -- "Ajukan ke Kepsek" --> PB-20_admin_forward_kepsek
    PB-20_admin_forward_kepsek -- "Verifikasi Jam Ajar" --> PB-20_kepsek_review_kepsek
    PB-20_kepsek_review_kepsek --> PB-20_kepsek_decide_payroll
    PB-20_kepsek_decide_payroll -- "Tidak Perlu Revisi" --> PB-20_admin_revise_payroll
    PB-20_admin_revise_payroll -- "Perbaiki Data" --> PB-20_admin_review_draft
    PB-20_kepsek_decide_payroll -- "Ya Disahkan" --> PB-20_system_lock_payroll
    PB-20_system_lock_payroll -- "Terbitkan Slip Gaji" --> PB-20_tutor_view_slip
    PB-20_tutor_view_slip -- "Unduh PDF" --> PB-20_tutor_out_slip
    PB-20_tutor_out_slip -- "Honor Diterima" --> PB-20_tutor_end
```

---

### 3.21. PB-21 Pengelolaan Presensi Lembur, Rapat, & Integrasi Payroll Multi-Peran
**Kode Proses:** `PB-21`  
**Halaman Draw.io:** `PB-21 Pengelolaan Presensi Lembur, Rapat, & Integrasi Payroll Multi-Peran`  
**Deskripsi Alur:** Alur tata kelola rapat dinas/guru dan lembur mandiri dimulai dari Super Admin yang membuka modul lembur secara vertikal ke bawah, membuat agenda rapat (peserta undangan didaftarkan berstatus awal menunggu hingga check-in aktual) atau menerima pengajuan lembur mandiri dari Tutor. Sistem Presensi memvalidasi keamanan foto bukti, keabsahan undangan, unique constraint `(kegiatan_lembur_id, user_id)`, dan status periode payroll belum terkunci saat mencatat presensi check-in rapat maupun antrean verifikasi lembur mandiri. Kepala Sekolah memverifikasi kelayakan pengajuan lembur mandiri secara atomik dengan pencegahan self-approval dan guard idempotensi. Sesi lembur yang disetujui diintegrasikan secara terpisah (tanpa tercampur ke sesi KBM) oleh Sistem Presensi ke dalam perhitungan penggajian bulanan multi-peran (honor mengajar KBM tutor + honor lembur rapat flat per sesi, serta honor kehadiran harian pegawai Rp 25.000 per hari hadir tuntas `jam_selesai IS NOT NULL`) dengan penerbitan slip PDF resmi dan ekspor rekonsiliasi SIMPIKAT menuju satu titik akhir selesai.

#### A. Struktur Swimlane & Aksi Utama
- **Lane `Super Admin`**:
  - Buka Modul Lembur dan Tentukan Jenis Agenda
  - Data Parameter Rapat Judul Tanggal dan Honor Sesi
  - Buka Tab Payroll Pegawai dan Tinjau Rekapitulasi
- **Lane `Kepala Sekolah`**:
  - Tinjau Detail Catatan dan Bukti Foto Lembur
  - Apakah Pengajuan Lembur Disetujui?
  - Cetak Slip PDF Resmi Pegawai
  - Dokumen Berkas Slip Gaji Pegawai PDF
- **Lane `Tutor`**:
  - Buka Halaman Lembur dan Pilih Agenda Rapat Aktif
  - Kirim Konfirmasi Check-in Kehadiran Rapat
  - Isi Form Pengajuan Lembur Mandiri Uraian Tugas
  - Berkas Bukti Foto Dokumentasi Lembur
- **Lane `Sistem Presensi`**:
  - Catat Presensi Kehadiran Rapat Status Disetujui
  - Rekam Pengajuan Lembur Mandiri Status Menunggu
  - Perbarui Status Presensi Lembur Menjadi Disetujui
  - Tandai Status Presensi Lembur Menjadi Ditolak
  - Akumulasikan Kehadiran Harian Pegawai dan Lembur Rapat
  - Generate Dokumen Slip Gaji PDF Resmi Pegawai

#### B. Diagram Alur BPMN (Mermaid.js Swimlane)
```mermaid
graph TB
    subgraph Lane_PB-21_admin [" 🏊 Super Admin "]
        direction TB
        PB-21_admin_start(["🟢 Mulai"])
        PB-21_admin_open_lembur["Buka Modul Lembur dan Tentukan Jenis Agenda"]
        PB-21_admin_in_rapat_param[/"📄 Data Parameter Rapat Judul Tanggal dan Honor Sesi"/]
        PB-21_admin_review_payroll["Buka Tab Payroll Pegawai dan Tinjau Rekapitulasi"]
        PB-21_admin_end(["🔴 Selesai"])
    end

    subgraph Lane_PB-21_tutor [" 🏊 Tutor "]
        direction TB
        PB-21_tutor_open_agenda["Buka Halaman Lembur dan Pilih Agenda Rapat Aktif"]
        PB-21_tutor_do_checkin["Kirim Konfirmasi Check-in Kehadiran Rapat"]
        PB-21_tutor_fill_mandiri["Isi Form Pengajuan Lembur Mandiri Uraian Tugas"]
        PB-21_tutor_in_bukti[/"📄 Berkas Bukti Foto Dokumentasi Lembur"/]
    end

    subgraph Lane_PB-21_kepsek [" 🏊 Kepala Sekolah "]
        direction TB
        PB-21_kepsek_review_lembur["Tinjau Detail Catatan dan Bukti Foto Lembur"]
        PB-21_kepsek_gate_decide{"Apakah Pengajuan Lembur Disetujui?"}
        PB-21_kepsek_print_slip["Cetak Slip PDF Resmi Pegawai"]
        PB-21_kepsek_out_slip[/"📄 Dokumen Berkas Slip Gaji Pegawai PDF"/]
    end

    subgraph Lane_PB-21_system [" 🏊 Sistem Presensi "]
        direction TB
        PB-21_system_save_rapat["Catat Presensi Kehadiran Rapat Status Disetujui"]
        PB-21_system_save_mandiri["Rekam Pengajuan Lembur Mandiri Status Menunggu"]
        PB-21_system_approve_lembur["Perbarui Status Presensi Lembur Menjadi Disetujui"]
        PB-21_system_reject_lembur["Tandai Status Presensi Lembur Menjadi Ditolak"]
        PB-21_system_calc_payroll["Akumulasikan Kehadiran Harian Pegawai dan Lembur Rapat"]
        PB-21_system_gen_slip["Generate Dokumen Slip Gaji PDF Resmi Pegawai"]
    end

    PB-21_admin_start --> PB-21_admin_open_lembur
    PB-21_admin_open_lembur -- "Buat Jadwal Rapat" --> PB-21_admin_in_rapat_param
    PB-21_admin_in_rapat_param -- "Jadwalkan Rapat" --> PB-21_tutor_open_agenda
    PB-21_tutor_open_agenda -- "Lakukan Check-in" --> PB-21_tutor_do_checkin
    PB-21_tutor_do_checkin -- "Simpan Presensi Rapat" --> PB-21_system_save_rapat
    PB-21_system_save_rapat -- "Presensi Rapat Tercatat" --> PB-21_system_calc_payroll

    PB-21_admin_open_lembur -- "Pengajuan Mandiri Non-Rapat" --> PB-21_tutor_fill_mandiri
    PB-21_tutor_fill_mandiri -- "Unggah Lampiran" --> PB-21_tutor_in_bukti
    PB-21_tutor_in_bukti -- "Kirim Pengajuan Mandiri" --> PB-21_system_save_mandiri
    PB-21_system_save_mandiri -- "Masuk Antrean Verifikasi" --> PB-21_kepsek_review_lembur
    PB-21_kepsek_review_lembur --> PB-21_kepsek_gate_decide

    PB-21_kepsek_gate_decide -- "Ya Disetujui" --> PB-21_system_approve_lembur
    PB-21_kepsek_gate_decide -- "Tidak Ditolak" --> PB-21_system_reject_lembur

    PB-21_system_reject_lembur -- "Pengajuan Selesai Diproses" --> PB-21_admin_end
    PB-21_system_approve_lembur -- "Integrasikan ke Payroll" --> PB-21_system_calc_payroll

    PB-21_system_calc_payroll -- "Tampilkan Rekap Pegawai" --> PB-21_admin_review_payroll
    PB-21_admin_review_payroll -- "Teruskan ke Kepsek" --> PB-21_kepsek_print_slip
    PB-21_kepsek_print_slip -- "Unduh Berkas Slip" --> PB-21_system_gen_slip
    PB-21_system_gen_slip -- "Kirim File PDF" --> PB-21_kepsek_out_slip
    PB-21_kepsek_out_slip -- "Slip Gaji Terbit" --> PB-21_admin_end
```

---

## 4. Panduan Ekspor & Visualisasi Draw.io

Seluruh proses bisnis di atas telah disinkronkan secara presisi ke dalam berkas grafis multi-page:
- **Lokasi Berkas:** [`docs/BPMN/Proses Bisnis yang Diusulkan.drawio`](file:///c:/laragon/www/presensi-pikat-v2/docs/BPMN/Proses%20Bisnis%20yang%20Diusulkan.drawio)
- **Aplikasi Pembuka:** Aplikasi Draw.io Desktop, Visual Studio Code (Ekstensi Draw.io Integration / XML Editor), atau [app.diagrams.net](https://app.diagrams.net).
- **Kepatuhan BPMN 2.0:** Menggunakan pemisahan swimlane terisolasi per aktor, pemisahan lane sistem komputasi/database, dan label eksplisit pada setiap cabang gateway keputusan.