<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder HAPUS data uji coba dummy.
 * Jalankan: php artisan db:seed --class=DummyUjiPresensiHapusSeeder
 *
 * Hanya menyentuh baris bertanda DUMMY (kode_pertemuan/foto/lokasi/alasan).
 */
class DummyUjiPresensiHapusSeeder extends Seeder
{
    public function run(): void
    {
        $n1 = DB::table('presensi')->where('kode_pertemuan', 'like', 'UJI_DUMMY-%')->delete();
        $n2 = DB::table('presensi_mandiri_murid')->where(function ($q) {
            $q->where('lokasi_masuk', 'DUMMY')->orWhere('foto_masuk', 'like', 'DUMMY%');
        })->delete();
        $n3 = DB::table('presensi_karyawan')->where('lokasi_mulai', 'DUMMY')->delete();
        $n4 = DB::table('pengajuan_izin_sakit')->where('alasan', 'UJI DUMMY - pengujian chart')->delete();

        $this->command?->info("DummyUjiPresensiHapusSeeder: presensi=$n1 murid=$n2 karyawan=$n3 izin=$n4 dihapus.");
    }
}
