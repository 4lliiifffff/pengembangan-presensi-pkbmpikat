<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder data dummy alpha khusus tanggal 9 November 2026.
 *
 * Jalankan seed:  php artisan db:seed --class=DummyAlpha9NovemberSeeder
 * Hapus dummy:    php artisan db:seed --class=DummyAlpha9NovemberHapusSeeder
 *
 * Mencakup:
 * 1. Jadwal Sesi KBM (status_kehadiran_murid = alpha)
 * 2. Presensi Mandiri Murid (status = alpha)
 * 3. Presensi KBM Tutor (status = alpha)
 * 4. Presensi Karyawan / Magang (status = alpha)
 */
class DummyAlpha9NovemberSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan data dummy tanggal 9 November sebelumnya agar idempotent
        $this->hapusDummyLama();

        $tgl = '2026-11-09';

        // ── 1. Jadwal Sesi KBM: status_kehadiran_murid = alpha ──
        // Sesi Pagi (08:00 - 10:00) Tutor 1 (Sendi) - Murid 1 & 2
        // Sesi Siang (10:30 - 12:30) Tutor 2 (Nailul) - Murid 3 & 4
        $sesiList = [
            [
                'tutor_id' => 1,
                'murid_id' => 1,
                'jam_masuk_rencana' => '08:00:00',
                'jam_pulang_rencana' => '10:00:00',
            ],
            [
                'tutor_id' => 1,
                'murid_id' => 2,
                'jam_masuk_rencana' => '08:00:00',
                'jam_pulang_rencana' => '10:00:00',
            ],
            [
                'tutor_id' => 2,
                'murid_id' => 3,
                'jam_masuk_rencana' => '10:30:00',
                'jam_pulang_rencana' => '12:30:00',
            ],
            [
                'tutor_id' => 2,
                'murid_id' => 4,
                'jam_masuk_rencana' => '10:30:00',
                'jam_pulang_rencana' => '12:30:00',
            ],
        ];

        foreach ($sesiList as $item) {
            DB::table('jadwal_sesi')->insert([
                'tutor_id' => $item['tutor_id'],
                'murid_id' => $item['murid_id'],
                'kategori_tutorial_id' => 1,
                'lokasi_presensi_id' => 1,
                'tanggal_rencana' => $tgl,
                'jam_masuk_rencana' => $item['jam_masuk_rencana'],
                'jam_pulang_rencana' => $item['jam_pulang_rencana'],
                'durasi_jam' => 2.00,
                'jenis_sesi' => 'reguler',
                'status' => 'terjadwal',
                'status_kehadiran_murid' => 'alpha',
                'catatan' => 'DUMMY_ALPHA_9NOV',
                'created_at' => $tgl.' 07:00:00',
                'updated_at' => $tgl.' 13:00:00',
            ]);
        }

        // ── 2. Presensi KBM Tutor: Alpha ──
        // Tutor 3 (Wina Karlina) dan Tutor 4 tercatat alpha untuk KBM
        $tutorAlphaList = [
            ['tutor_id' => 3, 'murid_id' => 1],
            ['tutor_id' => 4, 'murid_id' => 2],
        ];

        foreach ($tutorAlphaList as $row) {
            DB::table('presensi')->insert([
                'tutor_id' => $row['tutor_id'],
                'murid_id' => $row['murid_id'],
                'lokasi_presensi_id' => 1,
                'moda_pembelajaran' => 'sekolah',
                'durasi_pilihan' => 90,
                'kategori_tutorial_id' => 1,
                'nominal_honor_snapshot' => 75000,
                'is_flat_pertemuan_snapshot' => false,
                'tgl_presensi' => $tgl,
                'jam_mulai' => '08:00:00',
                'jam_selesai' => null,
                'foto_mulai' => null,
                'foto_selesai' => null,
                'lokasi_mulai' => 'DUMMY',
                'is_mocked' => false,
                'status' => 'alpha',
                'status_kehadiran' => 'alpha',
                'kode_pertemuan' => 'UJI_DUMMY-2026-11-09-ALPHA-TTR'.$row['tutor_id'].'-MRD'.$row['murid_id'],
                'menit_keterlambatan' => 0,
                'created_at' => $tgl.' 08:00:00',
                'updated_at' => $tgl.' 09:30:00',
            ]);
        }

        // ── 3. Presensi Mandiri Murid: Alpha ──
        // Murid 3 dan 4 tercatat alpha mandiri
        $muridAlphaList = [3, 4];
        foreach ($muridAlphaList as $muridId) {
            DB::table('presensi_mandiri_murid')->insert([
                'murid_id' => $muridId,
                'lokasi_presensi_id' => 1,
                'tgl_presensi' => $tgl,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'foto_masuk' => 'DUMMY_ALPHA',
                'lokasi_masuk' => 'DUMMY',
                'is_mocked' => false,
                'status' => 'alpha',
                'status_kehadiran' => 'alpha',
                'menit_keterlambatan' => 0,
                'created_at' => $tgl.' 08:00:00',
                'updated_at' => $tgl.' 12:00:00',
            ]);
        }

        // ── 4. Presensi Karyawan / Magang: Alpha ──
        // User ID 11 & 12 (Magang) tercatat alpha
        $karyawanAlphaList = [11, 12];
        foreach ($karyawanAlphaList as $userId) {
            DB::table('presensi_karyawan')->insert([
                'user_id' => $userId,
                'lokasi_presensi_id' => 1,
                'tgl_presensi' => $tgl,
                'jam_mulai' => null,
                'jam_selesai' => null,
                'foto_mulai' => null,
                'foto_selesai' => null,
                'lokasi_mulai' => 'DUMMY',
                'is_mocked' => false,
                'status' => 'alpha',
                'is_wfh' => false,
                'shift_nama' => 'Pagi',
                'status_kehadiran' => 'alpha',
                'menit_keterlambatan' => 0,
                'created_at' => $tgl.' 08:00:00',
                'updated_at' => $tgl.' 16:00:00',
            ]);
        }

        $this->command?->info("DummyAlpha9NovemberSeeder: Data dummy alpha untuk tanggal {$tgl} berhasil dimasukkan.");
    }

    private function hapusDummyLama(): void
    {
        app(DummyAlpha9NovemberHapusSeeder::class)->run();
    }
}
