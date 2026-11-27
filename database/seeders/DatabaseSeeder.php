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
            // Fase 1: Master Akademik, Tarif SK, Lembur, Geofencing, & Shift Kerja
            JenjangPaketSeeder::class,
            KategoriTutorialSeeder::class,
            KategoriLemburSeeder::class,
            LokasiPresensiSeeder::class,
            JadwalKerjaSeeder::class,

            // Fase 2: Akun Pengguna, SDM, Magang, Murid, & Kebijakan Presensi
            AdminSeeder::class,
            KaryawanSeeder::class,
            PengaturanPresensiSeeder::class,
            MagangSeeder::class,
            MuridSeeder::class,
        ]);
    }
}
