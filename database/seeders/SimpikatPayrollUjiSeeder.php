<?php

namespace Database\Seeders;

use App\Models\JenjangPaket;
use App\Models\KategoriLembur;
use App\Models\KategoriTutorial;
use App\Models\KegiatanLembur;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\PresensiLembur;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SimpikatPayrollUjiSeeder extends Seeder
{
    /**
     * Seeder khusus uji coba impor data kehadiran mengajar (KBM) dan rapat/lembur tutor
     * dari Presensi Pikat ke SIMPIKAT untuk memverifikasi kesesuaian nominal honor.
     *
     * Jalankan dengan:
     * php artisan db:seed --class=SimpikatPayrollUjiSeeder
     */
    public function run(): void
    {
        // Pastikan master tarif SK tutorial & kategori lembur sudah tersedia
        $this->call([
            KategoriTutorialSeeder::class,
            KategoriLemburSeeder::class,
        ]);

        $now = Carbon::now('Asia/Jakarta');
        $tahun = $now->year;
        $bulan = $now->month;

        // 1. Akun Admin Verifikator (gunakan admin eksisting jika sudah ada)
        $admin = User::where('role', 'admin')->first()
            ?? User::updateOrCreate(
                ['email' => 'admin.uji.simpikat@pkbmpikat.sch.id'],
                [
                    'nik' => '3213010101850001',
                    'nama_lengkap' => 'Admin Uji SIMPIKAT',
                    'password' => Hash::make('password123'),
                    'role' => 'admin',
                    'honor_harian' => 25000.00,
                    'is_active' => true,
                ]
            );

        // 2. Akun & Profil Tutor Uji SIMPIKAT
        $tutorUser = User::updateOrCreate(
            ['email' => 'ahmad.tutor.simpikat@pkbmpikat.sch.id'],
            [
                'nik' => '3213011508920001',
                'nama_lengkap' => 'Ahmad Fauzi, S.Pd.',
                'password' => Hash::make('password123'),
                'role' => 'tutor',
                'is_active' => true,
            ]
        );

        $tutor = Tutor::updateOrCreate(
            ['user_id' => $tutorUser->id],
            [
                'nik' => '3213011508920001',
                'nama_lengkap' => 'Ahmad Fauzi, S.Pd.',
                'jabatan' => 'Tutor Matematika & IPA',
                'email' => 'ahmad.tutor.simpikat@pkbmpikat.sch.id',
                'no_hp' => '081234567891',
                'alamat' => 'Subang, Jawa Barat',
            ]
        );

        // 3. Master Jenjang, Kelas, dan 2 Murid Uji (1 Reguler, 1 ABK)
        $jenjang = JenjangPaket::firstOrCreate(
            ['kode' => 'PAKET_B'],
            [
                'nama_jenjang' => 'Paket B (Setara SMP)',
                'is_aktif' => true,
                'urutan' => 2,
            ]
        );

        $kelas = Kelas::firstOrCreate(
            ['jenjang_paket_id' => $jenjang->id, 'nama_kelas' => 'Kelas 8B Uji SIMPIKAT'],
            ['tingkat' => 8]
        );

        $muridReguler = Siswa::updateOrCreate(
            ['no_absen' => 'UJI-SMP-001'],
            [
                'kelas_id' => $kelas->id,
                'tutor_id' => $tutor->id,
                'nama_murid' => 'Budi Santoso (Reguler)',
                'is_abk' => false,
                'no_hp' => '081200000101',
                'nama_wali' => 'Bapak Santoso',
                'status_murid' => 'aktif',
            ]
        );

        $muridAbk = Siswa::updateOrCreate(
            ['no_absen' => 'UJI-SMP-002'],
            [
                'kelas_id' => $kelas->id,
                'tutor_id' => $tutor->id,
                'nama_murid' => 'Siti Aisyah (ABK)',
                'is_abk' => true,
                'no_hp' => '081200000102',
                'nama_wali' => 'Ibu Aisyah',
                'status_murid' => 'aktif',
            ]
        );

        // 4. Ambil Master Kategori Tutorial SK
        $katKomunitas = KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('durasi_jam', 2.00)
            ->where('is_abk', false)
            ->where('is_gabungan', false)
            ->firstOrFail();

        $katKomunitasAbk = KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('durasi_jam', 2.00)
            ->where('is_abk', true)
            ->where('is_gabungan', false)
            ->firstOrFail();

        $katDl = KategoriTutorial::where('jenis_layanan', 'dl')
            ->where('durasi_jam', 1.50)
            ->where('is_abk', false)
            ->where('is_gabungan', false)
            ->firstOrFail();

        // 5. Data Kehadiran Mengajar (KBM) — 4 Sesi Selesai (Total Rp 350.000 | 7,5 Jam)
        $sesiKbmList = [
            [
                'tgl' => Carbon::create($tahun, $bulan, 5, 0, 0, 0, 'Asia/Jakarta')->toDateString(),
                'murid' => $muridReguler,
                'kategori' => $katKomunitas,
                'moda' => 'sekolah',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '10:00:00',
                'durasi' => 2.0,
                'nominal' => 75000.00,
                'kode' => sprintf('UJI-SIMPIKAT-%04d%02d-KBM1', $tahun, $bulan),
            ],
            [
                'tgl' => Carbon::create($tahun, $bulan, 8, 0, 0, 0, 'Asia/Jakarta')->toDateString(),
                'murid' => $muridReguler,
                'kategori' => $katKomunitas,
                'moda' => 'sekolah',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '10:00:00',
                'durasi' => 2.0,
                'nominal' => 75000.00,
                'kode' => sprintf('UJI-SIMPIKAT-%04d%02d-KBM2', $tahun, $bulan),
            ],
            [
                'tgl' => Carbon::create($tahun, $bulan, 11, 0, 0, 0, 'Asia/Jakarta')->toDateString(),
                'murid' => $muridAbk,
                'kategori' => $katKomunitasAbk,
                'moda' => 'sekolah',
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '12:00:00',
                'durasi' => 2.0,
                'nominal' => 100000.00,
                'kode' => sprintf('UJI-SIMPIKAT-%04d%02d-KBM3', $tahun, $bulan),
            ],
            [
                'tgl' => Carbon::create($tahun, $bulan, 14, 0, 0, 0, 'Asia/Jakarta')->toDateString(),
                'murid' => $muridReguler,
                'kategori' => $katDl,
                'moda' => 'online',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '14:30:00',
                'durasi' => 1.5,
                'nominal' => 100000.00,
                'kode' => sprintf('UJI-SIMPIKAT-%04d%02d-KBM4', $tahun, $bulan),
            ],
        ];

        foreach ($sesiKbmList as $sesi) {
            Presensi::updateOrCreate(
                [
                    'tutor_id' => $tutor->id,
                    'murid_id' => $sesi['murid']->id,
                    'tgl_presensi' => $sesi['tgl'],
                    'jam_mulai' => $sesi['jam_mulai'],
                ],
                [
                    'kategori_tutorial_id' => $sesi['kategori']->id,
                    'moda_pembelajaran' => $sesi['moda'],
                    'durasi_pilihan' => $sesi['durasi'],
                    'nominal_honor_snapshot' => $sesi['nominal'],
                    'kode_pertemuan' => $sesi['kode'],
                    'is_flat_pertemuan_snapshot' => false,
                    'jam_selesai' => $sesi['jam_selesai'],
                    'foto_mulai' => 'presensi/uji_simpikat_mulai.jpg',
                    'foto_selesai' => 'presensi/uji_simpikat_selesai.jpg',
                    'status' => 'hadir',
                    'status_kehadiran' => 'tepat_waktu',
                    'menit_keterlambatan' => 0,
                ]
            );
        }

        // 6. Data Kehadiran Rapat & Lembur Tutor (2 Disetujui = Rp 125.000, 1 Menunggu = Rp 0 / tidak dihitung)
        $katRapatGuru = KategoriLembur::where('kode_kategori', 'rapat_dewan_guru')->firstOrFail();
        $katPanitiaUjian = KategoriLembur::where('kode_kategori', 'kepanitiaan_ujian')->firstOrFail();

        $tglRapat1 = Carbon::create($tahun, $bulan, 16, 0, 0, 0, 'Asia/Jakarta')->toDateString();
        $tglRapat2 = Carbon::create($tahun, $bulan, 19, 0, 0, 0, 'Asia/Jakarta')->toDateString();
        $tglLemburPending = Carbon::create($tahun, $bulan, 21, 0, 0, 0, 'Asia/Jakarta')->toDateString();

        $kegiatanRapat1 = KegiatanLembur::updateOrCreate(
            [
                'judul_kegiatan' => 'Rapat Koordinasi Dewan Guru (Uji SIMPIKAT)',
                'tgl_kegiatan' => $tglRapat1,
            ],
            [
                'kategori_lembur_id' => $katRapatGuru->id,
                'penyelenggara_id' => $admin->id,
                'deskripsi' => 'Evaluasi pembelajaran bulanan & sinkronisasi jadwal KBM.',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '15:00:00',
                'tipe_kegiatan' => 'rapat',
                'nominal_per_sesi' => 50000.00,
                'status' => 'selesai',
            ]
        );

        $kegiatanRapat2 = KegiatanLembur::updateOrCreate(
            [
                'judul_kegiatan' => 'Rapat Persiapan Asesmen Akhir Semester (Uji SIMPIKAT)',
                'tgl_kegiatan' => $tglRapat2,
            ],
            [
                'kategori_lembur_id' => $katPanitiaUjian->id,
                'penyelenggara_id' => $admin->id,
                'deskripsi' => 'Penyusunan kisi-kisi soal & pembagian pengawas ujian.',
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '16:00:00',
                'tipe_kegiatan' => 'rapat',
                'nominal_per_sesi' => 75000.00,
                'status' => 'selesai',
            ]
        );

        PresensiLembur::updateOrCreate(
            [
                'kegiatan_lembur_id' => $kegiatanRapat1->id,
                'user_id' => $tutorUser->id,
            ],
            [
                'tgl_presensi' => $tglRapat1,
                'jam_masuk' => '13:00:00',
                'jam_keluar' => '15:00:00',
                'nominal_honor_sesi' => 50000.00,
                'catatan_kegiatan' => 'Hadir penuh rapat koordinasi dewan guru.',
                'status_verifikasi' => 'disetujui',
                'verifikator_id' => $admin->id,
                'diverifikasi_pada' => now('Asia/Jakarta'),
                'catatan_verifikator' => 'Terverifikasi hadir rapat.',
            ]
        );

        PresensiLembur::updateOrCreate(
            [
                'kegiatan_lembur_id' => $kegiatanRapat2->id,
                'user_id' => $tutorUser->id,
            ],
            [
                'tgl_presensi' => $tglRapat2,
                'jam_masuk' => '14:00:00',
                'jam_keluar' => '16:00:00',
                'nominal_honor_sesi' => 75000.00,
                'catatan_kegiatan' => 'Hadir rapat persiapan asesmen akhir semester.',
                'status_verifikasi' => 'disetujui',
                'verifikator_id' => $admin->id,
                'diverifikasi_pada' => now('Asia/Jakarta'),
                'catatan_verifikator' => 'Disetujui pimpinan.',
            ]
        );

        // 1 contoh lembur berstatus "menunggu" sebagai kontrol (TIDAK boleh masuk nominal honor & ekspor SIMPIKAT)
        PresensiLembur::updateOrCreate(
            [
                'kegiatan_lembur_id' => null,
                'user_id' => $tutorUser->id,
                'tgl_presensi' => $tglLemburPending,
            ],
            [
                'jam_masuk' => '16:00:00',
                'jam_keluar' => '17:30:00',
                'nominal_honor_sesi' => 50000.00,
                'catatan_kegiatan' => 'Lembur input nilai (Menunggu persetujuan - kontrol uji).',
                'status_verifikasi' => 'menunggu',
                'verifikator_id' => null,
                'diverifikasi_pada' => null,
                'catatan_verifikator' => null,
            ]
        );

        if ($this->command) {
            $periode = sprintf('%04d-%02d', $tahun, $bulan);
            $this->command->info("Seeder Uji Impor SIMPIKAT berhasil dijalankan untuk periode {$periode}!");
            $this->command->line('  Tutor Uji           : Ahmad Fauzi, S.Pd. (ahmad.tutor.simpikat@pkbmpikat.sch.id | password123)');
            $this->command->line('  Sesi KBM (4 sesi)   : 2x Komunitas (Rp 150.000) + 1x ABK (Rp 100.000) + 1x DL (Rp 100.000) = Rp 350.000 (7,5 Jam)');
            $this->command->line('  Sesi Rapat (2 sesi) : Rapat Guru (Rp 50.000) + Panitia Ujian (Rp 75.000) = Rp 125.000');
            $this->command->line('  Kontrol Pending     : 1x Lembur Menunggu (Rp 50.000) -> TIDAK ikut dihitung');
            $this->command->info('  Ekspektasi Total    : Rp 475.000 (6 sesi terhitung di ekspor JSON/CSV SIMPIKAT)');
        }
    }
}
