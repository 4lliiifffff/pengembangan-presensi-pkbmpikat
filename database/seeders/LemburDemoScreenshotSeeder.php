<?php

namespace Database\Seeders;

use App\Models\KategoriLembur;
use App\Models\KategoriTutorial;
use App\Models\KegiatanLembur;
use App\Models\Presensi;
use App\Models\PresensiLembur;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LemburDemoScreenshotSeeder extends Seeder
{
    /**
     * Seeder data demo lembur, rapat, dan KBM menggunakan akun eksisting di database
     * untuk kebutuhan tampilan /admin/lembur, /tutor/lembur, dan detail /admin/payroll.
     *
     * Jalankan dengan:
     * php artisan db:seed --class=LemburDemoScreenshotSeeder
     */
    public function run(): void
    {
        $this->call([
            KategoriTutorialSeeder::class,
            KategoriLemburSeeder::class,
        ]);

        // 1. Ambil akun Admin & Tutor yang sudah ada di sistem (utamakan akun asli, bukan akun uji)
        $admin = User::where('role', 'admin')
            ->orderBy('id')
            ->firstOrFail();

        $tutorUtama = Tutor::with('user')
            ->whereHas('user')
            ->where('email', '!=', 'ahmad.tutor.simpikat@pkbmpikat.sch.id')
            ->orderBy('id')
            ->first()
            ?? Tutor::with('user')->whereHas('user')->orderBy('id')->firstOrFail();

        $tutorKedua = Tutor::with('user')
            ->whereHas('user')
            ->where('id', '!=', $tutorUtama->id)
            ->orderBy('id')
            ->first();

        $murid = Siswa::orderBy('id')->firstOrFail();

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->copy()->startOfDay();
        $tahun = $now->year;
        $bulan = $now->month;

        $katRapatGuru = KategoriLembur::where('kode_kategori', 'rapat_dewan_guru')->firstOrFail();
        $katRapatDinas = KategoriLembur::where('kode_kategori', 'rapat_dinas')->firstOrFail();
        $katPanitiaUjian = KategoriLembur::where('kode_kategori', 'kepanitiaan_ujian')->firstOrFail();

        // 2. Agenda Rapat Hari Ini & Mendatang (status = terjadwal) -> tampil di /tutor/lembur
        KegiatanLembur::updateOrCreate(
            [
                'judul_kegiatan' => 'Rapat Evaluasi KBM & Persiapan Akhir Bulan',
                'tgl_kegiatan' => $today->toDateString(),
            ],
            [
                'kategori_lembur_id' => $katRapatGuru->id,
                'penyelenggara_id' => $admin->id,
                'deskripsi' => 'Evaluasi capaian pembelajaran murid dan koordinasi jadwal KBM bulan depan.',
                'jam_mulai' => '13:30:00',
                'jam_selesai' => '15:30:00',
                'tipe_kegiatan' => 'rapat',
                'nominal_per_sesi' => 50000.00,
                'status' => 'terjadwal',
            ]
        );

        KegiatanLembur::updateOrCreate(
            [
                'judul_kegiatan' => 'Rapat Koordinasi Kurikulum & Pengurus PKBM',
                'tgl_kegiatan' => $today->copy()->addDays(2)->toDateString(),
            ],
            [
                'kategori_lembur_id' => $katRapatDinas->id,
                'penyelenggara_id' => $admin->id,
                'deskripsi' => 'Pembahasan penjadwalan asesmen kesetaraan dan pembagian tugas tutor.',
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '12:00:00',
                'tipe_kegiatan' => 'rapat',
                'nominal_per_sesi' => 50000.00,
                'status' => 'terjadwal',
            ]
        );

        // 3. Kegiatan Rapat Selesai di Bulan Berjalan (untuk status Disetujui -> masuk Payroll)
        $tglSelesai1 = Carbon::create($tahun, $bulan, min(10, $now->day), 0, 0, 0, 'Asia/Jakarta')->toDateString();
        $tglSelesai2 = Carbon::create($tahun, $bulan, min(15, $now->day), 0, 0, 0, 'Asia/Jakarta')->toDateString();

        $rapatSelesai1 = KegiatanLembur::updateOrCreate(
            [
                'judul_kegiatan' => 'Rapat Dewan Guru Bulanan',
                'tgl_kegiatan' => $tglSelesai1,
            ],
            [
                'kategori_lembur_id' => $katRapatGuru->id,
                'penyelenggara_id' => $admin->id,
                'deskripsi' => 'Koordinasi rutin dewan guru dan evaluasi kehadiran murid.',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '15:00:00',
                'tipe_kegiatan' => 'rapat',
                'nominal_per_sesi' => 50000.00,
                'status' => 'selesai',
            ]
        );

        $rapatSelesai2 = KegiatanLembur::updateOrCreate(
            [
                'judul_kegiatan' => 'Rapat Kepanitiaan Asesmen Kesetaraan',
                'tgl_kegiatan' => $tglSelesai2,
            ],
            [
                'kategori_lembur_id' => $katPanitiaUjian->id,
                'penyelenggara_id' => $admin->id,
                'deskripsi' => 'Penyusunan jadwal pengawas dan validasi berkas soal asesmen.',
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '16:00:00',
                'tipe_kegiatan' => 'rapat',
                'nominal_per_sesi' => 75000.00,
                'status' => 'selesai',
            ]
        );

        // 4. Riwayat Presensi Lembur Tutor Utama — Lengkap 3 Status (Disetujui, Menunggu, Ditolak)
        // 4a. Disetujui (2 sesi = Rp 125.000)
        PresensiLembur::updateOrCreate(
            [
                'kegiatan_lembur_id' => $rapatSelesai1->id,
                'user_id' => $tutorUtama->user_id,
            ],
            [
                'tgl_presensi' => $tglSelesai1,
                'jam_masuk' => '13:00:00',
                'jam_keluar' => '15:00:00',
                'nominal_honor_sesi' => 50000.00,
                'catatan_kegiatan' => 'Mengikuti rapat dewan guru bulanan sampai selesai.',
                'status_verifikasi' => 'disetujui',
                'verifikator_id' => $admin->id,
                'diverifikasi_pada' => $now->copy()->subDays(2),
                'catatan_verifikator' => 'Kehadiran rapat terverifikasi.',
            ]
        );

        PresensiLembur::updateOrCreate(
            [
                'kegiatan_lembur_id' => $rapatSelesai2->id,
                'user_id' => $tutorUtama->user_id,
            ],
            [
                'tgl_presensi' => $tglSelesai2,
                'jam_masuk' => '14:00:00',
                'jam_keluar' => '16:00:00',
                'nominal_honor_sesi' => 75000.00,
                'catatan_kegiatan' => 'Koordinasi kepanitiaan asesmen kesetaraan.',
                'status_verifikasi' => 'disetujui',
                'verifikator_id' => $admin->id,
                'diverifikasi_pada' => $now->copy()->subDay(),
                'catatan_verifikator' => 'Disetujui sesuai daftar hadir panitia.',
            ]
        );

        // 4b. Menunggu Verifikasi (tampil tombol Setujui & Tolak di /admin/lembur)
        $tglMenunggu = Carbon::create($tahun, $bulan, min(20, $now->day), 0, 0, 0, 'Asia/Jakarta')->toDateString();
        PresensiLembur::updateOrCreate(
            [
                'kegiatan_lembur_id' => null,
                'user_id' => $tutorUtama->user_id,
                'tgl_presensi' => $tglMenunggu,
            ],
            [
                'jam_masuk' => '16:00:00',
                'jam_keluar' => '17:30:00',
                'nominal_honor_sesi' => 50000.00,
                'catatan_kegiatan' => 'Lembur penyusunan modul ajar dan rekap nilai tugas murid.',
                'status_verifikasi' => 'menunggu',
                'verifikator_id' => null,
                'diverifikasi_pada' => null,
                'catatan_verifikator' => null,
            ]
        );

        // 4c. Ditolak (dengan catatan verifikator)
        $tglDitolak = Carbon::create($tahun, $bulan, min(18, $now->day), 0, 0, 0, 'Asia/Jakarta')->toDateString();
        PresensiLembur::updateOrCreate(
            [
                'kegiatan_lembur_id' => null,
                'user_id' => $tutorUtama->user_id,
                'tgl_presensi' => $tglDitolak,
            ],
            [
                'jam_masuk' => '17:00:00',
                'jam_keluar' => '18:00:00',
                'nominal_honor_sesi' => 50000.00,
                'catatan_kegiatan' => 'Klaim lembur administrasi tambahan tanpa jadwal penugasan.',
                'status_verifikasi' => 'ditolak',
                'verifikator_id' => $admin->id,
                'diverifikasi_pada' => $now->copy()->subDay(),
                'catatan_verifikator' => 'Belum ada penugasan resmi / foto bukti kegiatan.',
            ]
        );

        // Tambahan 1 pengajuan menunggu dari Tutor Kedua (jika ada) agar daftar /admin/lembur makin variatif
        if ($tutorKedua) {
            PresensiLembur::updateOrCreate(
                [
                    'kegiatan_lembur_id' => null,
                    'user_id' => $tutorKedua->user_id,
                    'tgl_presensi' => $tglMenunggu,
                ],
                [
                    'jam_masuk' => '15:30:00',
                    'jam_keluar' => '17:00:00',
                    'nominal_honor_sesi' => 50000.00,
                    'catatan_kegiatan' => 'Piket khusus persiapan ruang belajar dan berkas akreditasi.',
                    'status_verifikasi' => 'menunggu',
                    'verifikator_id' => null,
                    'diverifikasi_pada' => null,
                    'catatan_verifikator' => null,
                ]
            );
        }

        // 5. Pastikan Tutor Utama punya minimal 2 sesi KBM hadir selesai di bulan berjalan
        //    agar Detail Slip Gaji di /admin/payroll menampilkan pemisahan Honor KBM vs Honor Lembur/Rapat
        $katKomunitas = KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('durasi_jam', 2.00)
            ->where('is_abk', false)
            ->where('is_gabungan', false)
            ->firstOrFail();

        $kbmDates = [
            Carbon::create($tahun, $bulan, min(6, $now->day), 0, 0, 0, 'Asia/Jakarta')->toDateString(),
            Carbon::create($tahun, $bulan, min(12, $now->day), 0, 0, 0, 'Asia/Jakarta')->toDateString(),
        ];

        foreach ($kbmDates as $idx => $tglKbm) {
            Presensi::updateOrCreate(
                [
                    'tutor_id' => $tutorUtama->id,
                    'murid_id' => $murid->id,
                    'tgl_presensi' => $tglKbm,
                    'jam_mulai' => '08:00:00',
                ],
                [
                    'kategori_tutorial_id' => $katKomunitas->id,
                    'moda_pembelajaran' => 'sekolah',
                    'durasi_pilihan' => 2.0,
                    'nominal_honor_snapshot' => 75000.00,
                    'kode_pertemuan' => sprintf('DEMO-LEMBUR-%04d%02d-KBM%d', $tahun, $bulan, $idx + 1),
                    'is_flat_pertemuan_snapshot' => false,
                    'jam_selesai' => '10:00:00',
                    'foto_mulai' => 'presensi/demo_kbm_mulai.jpg',
                    'foto_selesai' => 'presensi/demo_kbm_selesai.jpg',
                    'status' => 'hadir',
                    'status_kehadiran' => 'tepat_waktu',
                    'menit_keterlambatan' => 0,
                ]
            );
        }

        if ($this->command) {
            $periode = sprintf('%04d-%02d', $tahun, $bulan);
            $this->command->info("LemburDemoScreenshotSeeder berhasil dijalankan untuk periode {$periode}!");
            $this->command->line("  Akun Admin Eksisting : {$admin->nama_lengkap} ({$admin->email})");
            $this->command->line("  Akun Tutor Utama     : {$tutorUtama->nama_lengkap} ({$tutorUtama->user->email})");
            if ($tutorKedua) {
                $this->command->line("  Akun Tutor Kedua     : {$tutorKedua->nama_lengkap} ({$tutorKedua->user->email})");
            }
            $this->command->line('  Data /admin/lembur   : 2 Disetujui, 1-2 Menunggu (ada tombol Verifikasi), 1 Ditolak');
            $this->command->line('  Data /tutor/lembur   : 2 Agenda Rapat terjadwal + 4 Riwayat (Disetujui, Menunggu, Ditolak)');
            $this->command->line('  Data /admin/payroll  : Detail slip gaji Tutor Utama menampilkan Honor KBM + Honor Lembur/Rapat (Rp 125.000)');
        }
    }
}
