<?php

namespace Database\Seeders;

use App\Models\LokasiPresensi;
use Illuminate\Database\Seeder;

class LokasiPresensiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $nama = config('lokasi.sekolah_nama', 'PKBM Pikat');
        $lat = (float) config('lokasi.sekolah_lat', -6.9308526492339295);
        $lng = (float) config('lokasi.sekolah_lng', 107.60746330217363);
        $radius = (int) config('lokasi.radius_meter', 100);

        LokasiPresensi::updateOrCreate(
            ['nama_lokasi' => $nama],
            [
                'alamat' => 'Bandung, Jawa Barat',
                'tipe' => 'pusat',
                'latitude' => $lat,
                'longitude' => $lng,
                'radius_meter' => $radius,
                'is_active' => true,
                'keterangan' => 'Gedung Utama PKBM Pikat (Pusat Pembelajaran & Kantor)',
            ]
        );

        LokasiPresensi::updateOrCreate(
            ['nama_lokasi' => 'Saung Belajar Komunitas Pikat'],
            [
                'alamat' => 'Jl. Pungkur, Regol, Kota Bandung, Jawa Barat',
                'tipe' => 'komunitas',
                'latitude' => -6.9295000,
                'longitude' => 107.6085000,
                'radius_meter' => 150,
                'is_active' => true,
                'keterangan' => 'Titik Pembelajaran Komunitas & Kegiatan Praktik Lapangan PKBM Pikat',
            ]
        );
    }
}
