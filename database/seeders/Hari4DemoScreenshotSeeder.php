<?php

namespace Database\Seeders;

use App\Models\JadwalSesi;
use App\Models\KategoriTutorial;
use App\Models\LokasiPresensi;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Tutor;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class Hari4DemoScreenshotSeeder extends Seeder
{
    /**
     * Seeder data demo khusus Hari Ke-4 (menggunakan akun eksisting di database):
     * 1. Jadwal KBM selesai hari ini dengan presensi terhubung -> tombol "Cek Presensi" tampil di /admin/jadwal
     * 2. Pengajuan Lupa Lapor berstatus pending -> siap diuji notifikasi di /admin/lupa-lapor & /kepsek/lupa-lapor
     * 3. 16 Pengajuan Izin berstatus pending -> pagination halaman 1 & 2 tampil di /kepsek/pengajuan-izin?status=pending
     *    + data presensi hari ini agar /kepsek/laporan (tab Hari Operasional) & Cetak PDF terisi lengkap.
     *
     * Jalankan dengan:
     * php artisan db:seed --class=Hari4DemoScreenshotSeeder
     */
    public function run(): void
    {
        $this->call([
            KategoriTutorialSeeder::class,
        ]);

        $tutors = Tutor::with('user')
            ->whereHas('user')
            ->where('email', '!=', 'ahmad.tutor.simpikat@pkbmpikat.sch.id')
            ->orderBy('id')
            ->limit(3)
            ->get();

        if ($tutors->isEmpty()) {
            $tutors = Tutor::with('user')->whereHas('user')->orderBy('id')->limit(3)->get();
        }

        $tutorUtama = $tutors->firstOrFail();
        $tutorKedua = $tutors->get(1) ?? $tutorUtama;

        $murids = Siswa::orderBy('id')->limit(2)->get();
        $murid1 = $murids->firstOrFail();
        $murid2 = $murids->get(1) ?? $murid1;

        $katKomunitas = KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('durasi_jam', 2.00)
            ->where('is_abk', false)
            ->where('is_gabungan', false)
            ->firstOrFail();

        $lokasi = LokasiPresensi::orderBy('id')->first();

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        // 1. Sesi Jadwal KBM Hari Ini yang Sudah Selesai + Terhubung ke Presensi
        //    -> Tombol "Cek Presensi" langsung muncul di /admin/jadwal (tanggal hari ini)
        //    -> Sekaligus mengisi data Tab Hari Operasional di /kepsek/laporan & Cetak PDF
        $sesiHariIni = [
            [
                'tutor' => $tutorUtama,
                'murid' => $murid1,
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '10:00:00',
                'kode' => 'DEMO-HARI4-SESI-1-'.$now->format('Ymd'),
                'catatan' => 'Sesi KBM pagi selesai — siap klik tombol Cek Presensi.',
            ],
            [
                'tutor' => $tutorKedua,
                'murid' => $murid2,
                'jam_mulai' => '10:30:00',
                'jam_selesai' => '12:30:00',
                'kode' => 'DEMO-HARI4-SESI-2-'.$now->format('Ymd'),
                'catatan' => 'Sesi KBM siang selesai — tampil di Hari Operasional & PDF Kepsek.',
            ],
        ];

        foreach ($sesiHariIni as $item) {
            $presensi = Presensi::updateOrCreate(
                [
                    'tutor_id' => $item['tutor']->id,
                    'murid_id' => $item['murid']->id,
                    'tgl_presensi' => $today,
                    'jam_mulai' => $item['jam_mulai'],
                ],
                [
                    'kategori_tutorial_id' => $katKomunitas->id,
                    'lokasi_presensi_id' => $lokasi?->id,
                    'moda_pembelajaran' => 'sekolah',
                    'durasi_pilihan' => 2.0,
                    'nominal_honor_snapshot' => 75000.00,
                    'kode_pertemuan' => $item['kode'],
                    'is_flat_pertemuan_snapshot' => false,
                    'jam_selesai' => $item['jam_selesai'],
                    'foto_mulai' => 'presensi/demo_hari4_mulai.jpg',
                    'foto_selesai' => 'presensi/demo_hari4_selesai.jpg',
                    'status' => 'hadir',
                    'status_kehadiran' => 'tepat_waktu',
                    'menit_keterlambatan' => 0,
                ]
            );

            JadwalSesi::updateOrCreate(
                [
                    'tutor_id' => $item['tutor']->id,
                    'murid_id' => $item['murid']->id,
                    'tanggal_rencana' => $today,
                    'jam_masuk_rencana' => $item['jam_mulai'],
                ],
                [
                    'kategori_tutorial_id' => $katKomunitas->id,
                    'lokasi_presensi_id' => $lokasi?->id,
                    'jam_pulang_rencana' => $item['jam_selesai'],
                    'durasi_jam' => 2.0,
                    'jenis_sesi' => 'reguler',
                    'status' => 'selesai',
                    'presensi_id' => $presensi->id,
                    'catatan' => $item['catatan'],
                ]
            );
        }

        // 2. Pengajuan Lupa Lapor (2 data pending) -> siap uji notifikasi persetujuan/penolakan
        PengajuanLupaLapor::updateOrCreate(
            [
                'tutor_id' => $tutorUtama->id,
                'murid_id' => $murid1->id,
                'tanggal' => $now->copy()->subDays(2)->toDateString(),
            ],
            [
                'user_id' => $tutorUtama->user_id,
                'role' => 'tutor',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '10:00:00',
                'alasan' => 'Kendala jaringan internet saat hendak menekan tombol clock-out di kelas.',
                'status' => 'pending',
            ]
        );

        PengajuanLupaLapor::updateOrCreate(
            [
                'tutor_id' => $tutorKedua->id,
                'murid_id' => $murid2->id,
                'tanggal' => $now->copy()->subDays(3)->toDateString(),
            ],
            [
                'user_id' => $tutorKedua->user_id,
                'role' => 'tutor',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '15:00:00',
                'alasan' => 'Baterai perangkat habis tepat setelah sesi bimbingan selesai.',
                'status' => 'pending',
            ]
        );

        // 3. 16 Pengajuan Izin/Sakit berstatus pending -> memicu Pagination (Halaman 1 & 2)
        //    di /kepsek/pengajuan-izin?status=pending
        $alasanContoh = [
            'Keperluan keluarga mendesak di luar kota.',
            'Kontrol kesehatan rutin di klinik.',
            'Mengikuti seminar pendidikan kesetaraan.',
            'Demam dan memerlukan istirahat 1 hari.',
            'Urusan administrasi kependudukan.',
        ];

        for ($i = 1; $i <= 16; $i++) {
            $t = $tutors[($i - 1) % $tutors->count()];
            $tglIzin = $now->copy()->addDays($i)->toDateString();

            PengajuanIzinSakit::updateOrCreate(
                [
                    'tutor_id' => $t->id,
                    'tgl_mulai' => $tglIzin,
                    'tgl_selesai' => $tglIzin,
                ],
                [
                    'user_id' => $t->user_id,
                    'jenis' => $i % 3 === 0 ? 'sakit' : 'izin',
                    'alasan' => "[Demo Pagination #{$i}] ".$alasanContoh[($i - 1) % count($alasanContoh)],
                    'status' => 'pending',
                ]
            );
        }

        if ($this->command) {
            $this->command->info("Hari4DemoScreenshotSeeder berhasil dijalankan untuk tanggal {$today}!");
            $this->command->line("  1. /admin/jadwal               : 2 sesi KBM hari ini berstatus selesai -> tombol hijau 'Cek Presensi' langsung tampil.");
            $this->command->line('  2. /admin/lupa-lapor & kepsek  : 2 pengajuan Lupa Lapor pending siap disetujui/ditolak.');
            $this->command->line('  3. /kepsek/pengajuan-izin      : 16 pengajuan Izin/Sakit pending -> filter status=pending langsung muncul Halaman 1 & 2.');
            $this->command->line('  4. /kepsek/laporan & Cetak PDF : Tab Hari Operasional hari ini terisi 2 sesi KBM selesai.');
        }
    }
}
