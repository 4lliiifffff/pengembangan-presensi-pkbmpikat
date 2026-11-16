<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder untuk menghapus data dummy alpha 9 November 2026.
 * Jalankan: php artisan db:seed --class=DummyAlpha9NovemberHapusSeeder
 */
class DummyAlpha9NovemberHapusSeeder extends Seeder
{
    public function run(): void
    {
        $nJadwal = DB::table('jadwal_sesi')
            ->where('catatan', 'DUMMY_ALPHA_9NOV')
            ->delete();

        $nPresensi = DB::table('presensi')
            ->where('kode_pertemuan', 'like', 'UJI_DUMMY-2026-11-09-ALPHA-%')
            ->delete();

        $nMurid = DB::table('presensi_mandiri_murid')
            ->where('tgl_presensi', '2026-11-09')
            ->where(function ($q) {
                $q->where('lokasi_masuk', 'DUMMY')
                    ->orWhere('foto_masuk', 'like', 'DUMMY_ALPHA%');
            })
            ->delete();

        $nKaryawan = DB::table('presensi_karyawan')
            ->where('tgl_presensi', '2026-11-09')
            ->where('lokasi_mulai', 'DUMMY')
            ->delete();

        $this->command?->info("DummyAlpha9NovemberHapusSeeder selesai: jadwal_sesi={$nJadwal}, presensi={$nPresensi}, presensi_mandiri_murid={$nMurid}, presensi_karyawan={$nKaryawan} dihapus.");
    }
}
