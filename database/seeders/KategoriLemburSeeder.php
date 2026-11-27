<?php

namespace Database\Seeders;

use App\Models\KategoriLembur;
use Illuminate\Database\Seeder;

class KategoriLemburSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'kode_kategori' => 'rapat_dewan_guru',
                'nama_kategori' => 'Rapat Dewan Guru & Pengurus',
                'nominal_default' => 50000,
                'keterangan' => 'Rapat koordinasi rutin dewan guru, evaluasi KBM, dan kurikulum PKBM.',
                'is_aktif' => true,
            ],
            [
                'kode_kategori' => 'rapat_dinas',
                'nama_kategori' => 'Rapat Dinas & Koordinasi Yayasan',
                'nominal_default' => 50000,
                'keterangan' => 'Rapat dinas pimpinan, staf admin, dan yayasan.',
                'is_aktif' => true,
            ],
            [
                'kode_kategori' => 'piket_khusus',
                'nama_kategori' => 'Piket Operasional / Tugas Khusus',
                'nominal_default' => 50000,
                'keterangan' => 'Piket di luar jam operasional atau tugas administrasi khusus.',
                'is_aktif' => true,
            ],
            [
                'kode_kategori' => 'kepanitiaan_ujian',
                'nama_kategori' => 'Kepanitiaan Ujian / Asesmen',
                'nominal_default' => 75000,
                'keterangan' => 'Pengawasan dan kepanitiaan ujian kesetaraan, STS, SAS, atau ANBK.',
                'is_aktif' => true,
            ],
            [
                'kode_kategori' => 'akreditasi_lembaga',
                'nama_kategori' => 'Tim Persiapan Akreditasi BAN-PDM',
                'nominal_default' => 75000,
                'keterangan' => 'Penyusunan borang, dokumen bukti fisik, dan visitasi akreditasi.',
                'is_aktif' => true,
            ],
        ];

        foreach ($items as $item) {
            KategoriLembur::updateOrCreate(
                ['kode_kategori' => $item['kode_kategori']],
                $item
            );
        }
    }
}
