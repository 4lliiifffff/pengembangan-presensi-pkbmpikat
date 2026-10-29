<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database in strict topological dependency order.
     */
    public function run(): void
    {
        $this->call([
            // Fase 1: Master Akademik, Tarif SK, Geofencing, & Shift Kerja
            JenjangPaketSeeder::class,
            KategoriTutorialSeeder::class,
            LokasiPresensiSeeder::class,
            JadwalKerjaSeeder::class,

            // Fase 2: Akun Pengguna, SDM, Magang, Murid, & Kebijakan Presensi
            AdminSeeder::class,
            KaryawanSeeder::class,
            PengaturanPresensiSeeder::class,
            MagangSeeder::class,
            MuridSeeder::class,

            // Fase 3: Penjadwalan KBM (Pola Rutin Mingguan & Realisasi Sesi Harian)
            JadwalRutinDanSesiSeeder::class,

            // Fase 4: Transaksi Presensi & Verifikasi Berjenjang
            PresensiKbmSeeder::class,
            PresensiMandiriMuridSeeder::class,
            PresensiKaryawanSeeder::class,
            PengajuanIzinDanLupaLaporSeeder::class,
        ]);
    }
}
