<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder uji coba data presensi DUMMY (tidak dipakai production).
 * Seed:   php artisan db:seed --class=DummyUjiPresensiSeeder
 * Hapus:  php artisan db:seed --class=DummyUjiPresensiHapusSeeder
 *
 * Idempotent: sebelum insert, baris dummy lama (penanda DUMMY) dihapus dulu.
 * Semua akun memakai data seeder utama yang sudah ada.
 */
class DummyUjiPresensiSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan dummy lama agar re-seed tidak duplikat
        $this->hapusDummy();

        // Akun dari seeder utama
        $tutorIds = [1, 2, 3, 4, 6];                 // Sendi, Nailul, Wina, Inka
        $muridIds = [1, 2, 3, 4];                    // Ari, Rafardhan, Reiya, +1
        $pegawaiIds = [1, 2];                        // admin, kepala_sekolah
        $magangIds = [11, 12];                       // Alif, Zeldi

        // ── Tutor: 8 hari × campuran status & moda (sekolah / kunjungan_rumah / online) ──
        $tutorHari = [
            '2026-11-03' => ['hadir', 'sekolah', null],
            '2026-11-04' => ['hadir', 'sekolah', 15],
            '2026-11-05' => ['hadir', 'online', null],
            '2026-11-06' => ['izin', 'sekolah', null],
            '2026-11-10' => ['sakit', 'kunjungan_rumah', null],
            '2026-11-12' => ['alpha', 'sekolah', null],
            '2026-11-14' => ['hadir', 'online', null],
            '2026-11-17' => ['hadir', 'kunjungan_rumah', 25],
        ];
        foreach ($tutorHari as $tgl => [$status, $moda, $telat]) {
            foreach ($tutorIds as $i => $tutorId) {
                $muridId = $muridIds[$i % count($muridIds)];
                if ($this->adaPresensi('presensi', 'tutor_id', $tutorId, $tgl)) {
                    continue; // skip: sudah ada data presensi asli
                }
                DB::table('presensi')->insert([
                    'tutor_id' => $tutorId,
                    'murid_id' => $muridId,
                    'lokasi_presensi_id' => 1,
                    'moda_pembelajaran' => $moda,
                    'link_daring' => $moda === 'online' ? 'https://meet.uji-dummy.test/'.$tgl : null,
                    'durasi_pilihan' => 90,
                    'kategori_tutorial_id' => 1,
                    'nominal_honor_snapshot' => 75000,
                    'is_flat_pertemuan_snapshot' => false,
                    'tgl_presensi' => $tgl,
                    'jam_mulai' => '08:00:00',
                    'jam_selesai' => $status === 'hadir' ? '09:30:00' : null,
                    'foto_mulai' => $status === 'hadir' ? 'DUMMY' : null,
                    'foto_selesai' => $status === 'hadir' ? 'DUMMY' : null,
                    'lokasi_mulai' => 'DUMMY',
                    'is_mocked' => false,
                    'status' => $status,
                    'status_kehadiran' => $status === 'hadir' ? 'hadir' : 'hadir',
                    'kode_pertemuan' => 'UJI_DUMMY-'.$tgl.'-'.$tutorId,
                    'menit_keterlambatan' => $telat ?? 0,
                    'created_at' => $tgl.' 08:00:00',
                    'updated_at' => $tgl.' 09:30:00',
                ]);
            }
        }

        // ── Murid mandiri: hadir / terlambat / izin ──
        $muridHari = [
            '2026-11-03' => 'hadir',
            '2026-11-04' => 'hadir',
            '2026-11-05' => 'terlambat',
            '2026-11-06' => 'hadir',
            '2026-11-10' => 'izin',
            '2026-11-12' => 'sakit',
            '2026-11-17' => 'hadir',
        ];
        foreach ($muridHari as $tgl => $kehadiran) {
            foreach ($muridIds as $j => $muridId) {
                if ($kehadiran !== 'hadir' && $j % 2 === 1) {
                    continue; // tidak semua murid izin/sakit di hari yang sama
                }
                if ($this->adaPresensi('presensi_mandiri_murid', 'murid_id', $muridId, $tgl)) {
                    continue; // skip: sudah ada data presensi asli
                }
                $isHadir = $kehadiran === 'hadir';
                DB::table('presensi_mandiri_murid')->insert([
                    'murid_id' => $muridId,
                    'lokasi_presensi_id' => 1,
                    'tgl_presensi' => $tgl,
                    'jam_masuk' => $isHadir ? '07:30:00' : null,
                    'jam_pulang' => $isHadir ? '12:00:00' : null,
                    'foto_masuk' => $isHadir ? 'DUMMY' : 'DUMMY_IZIN',
                    'lokasi_masuk' => $isHadir ? 'DUMMY' : null,
                    'is_mocked' => false,
                    'status' => $isHadir ? 'hadir' : $kehadiran,
                    'status_kehadiran' => $kehadiran === 'terlambat' ? 'terlambat' : 'hadir',
                    'menit_keterlambatan' => $kehadiran === 'terlambat' ? 15 : 0,
                    'created_at' => $tgl.' 07:30:00',
                    'updated_at' => $tgl.' 12:00:00',
                ]);
            }
        }

        // ── Pegawai: hadir / terlambat / WFH / alpha ──
        $pegawaiHari = [
            '2026-11-03' => ['hadir', 0, false],
            '2026-11-05' => ['hadir', 10, true],   // WFH
            '2026-11-10' => ['hadir', 0, false],
            '2026-11-12' => ['alpha', 0, false],
            '2026-11-17' => ['hadir', 20, true],
        ];
        foreach ($pegawaiHari as $tgl => [$status, $telat, $wfh]) {
            foreach ([...$pegawaiIds, ...$magangIds] as $userId) {
                $isHadir = $status === 'hadir';
                if ($this->adaPresensi('presensi_karyawan', 'user_id', $userId, $tgl)) {
                    continue; // skip: sudah ada data presensi asli
                }
                DB::table('presensi_karyawan')->insert([
                    'user_id' => $userId,
                    'lokasi_presensi_id' => 1,
                    'tgl_presensi' => $tgl,
                    'jam_mulai' => $isHadir ? '08:00:00' : null,
                    'jam_selesai' => $isHadir ? '16:00:00' : null,
                    'foto_mulai' => $isHadir ? 'DUMMY' : null,
                    'foto_selesai' => $isHadir ? 'DUMMY' : null,
                    'lokasi_mulai' => 'DUMMY',
                    'is_mocked' => false,
                    'status' => $status,
                    'is_wfh' => $isHadir ? $wfh : false,
                    'shift_nama' => 'Pagi',
                    'status_kehadiran' => 'hadir',
                    'menit_keterlambatan' => $telat,
                    'created_at' => $tgl.' 08:00:00',
                    'updated_at' => $tgl.' 16:00:00',
                ]);
            }
        }

        // ── Pengajuan izin/sakit tutor: pending / disetujui / ditolak ──
        $pengajuan = [
            ['2026-11-03', 'izin', 'disetujui'],
            ['2026-11-06', 'izin', 'pending'],
            ['2026-11-10', 'sakit', 'disetujui'],
            ['2026-11-12', 'sakit', 'pending'],
            ['2026-11-17', 'izin', 'ditolak'],
        ];
        foreach ($pengajuan as [$tgl, $jenis, $status]) {
            DB::table('pengajuan_izin_sakit')->insert([
                'tutor_id' => 1,
                'jenis' => $jenis,
                'tgl_mulai' => $tgl,
                'tgl_selesai' => $tgl,
                'alasan' => 'UJI DUMMY - pengujian chart',
                'status' => $status,
                'created_at' => $tgl.' 07:00:00',
                'updated_at' => $tgl.' 07:00:00',
            ]);
        }

        $this->command?->info('DummyUjiPresensiSeeder: data uji coba variasi lengkap dimasukkan.');
    }

    private function adaPresensi(string $table, string $userCol, int $id, string $tgl): bool
    {
        return DB::table($table)
            ->where($userCol, $id)
            ->where('tgl_presensi', $tgl)
            ->exists();
    }

    private function hapusDummy(): void
    {
        app(DummyUjiPresensiHapusSeeder::class)->run();
    }
}
