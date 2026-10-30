<?php

namespace Database\Seeders;

use App\Models\Magang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MagangSeeder extends Seeder
{
    /**
     * Run the database seeds for Peserta Magang / PKL PKBM Pikat.
     */
    public function run(): void
    {
        $magangList = [
            // 1. Muhamad Alif Nur Rohman (Politeknik Negeri Subang)
            [
                'nik' => 'MGG001',
                'nama_lengkap' => 'Muhamad Alif Nur Rohman',
                'email' => 'alif.magang@pkbmpikat.com',
                'no_hp' => '085721001001',
                'asal_instansi' => 'Politeknik Negeri Subang',
                'jurusan' => 'Manajemen Informatika',
                'nim_nis' => '10111033',
                'tgl_mulai' => '2026-08-03',
                'tgl_selesai' => '2027-01-08',
                'status_magang' => 'aktif',
                'pembimbing_lapangan' => 'Natasya Dwi Putri',
                'alamat' => 'Subang, Jawa Barat',
                'is_active_user' => 1,
            ],
            // 2. Muhamad Zeldi Fadilillah (Politeknik Negeri Subang)
            [
                'nik' => 'MGG002',
                'nama_lengkap' => 'Muhamad Zeldi Fadilillah',
                'email' => 'zeldi.magang@pkbmpikat.com',
                'no_hp' => '085721001002',
                'asal_instansi' => 'Politeknik Negeri Subang',
                'jurusan' => 'Manajemen Informatika',
                'nim_nis' => '10111032',
                'tgl_mulai' => '2026-08-03',
                'tgl_selesai' => '2027-01-08',
                'status_magang' => 'aktif',
                'pembimbing_lapangan' => 'Natasya Dwi Putri',
                'alamat' => 'Subang, Jawa Barat',
                'is_active_user' => 1,
            ],
            // 3. Rizky Pratama Putra (UPI)
            [
                'nik' => 'MGG003',
                'nama_lengkap' => 'Rizky Pratama Putra',
                'email' => 'rizky.magang@pkbmpikat.com',
                'no_hp' => '085721001003',
                'asal_instansi' => 'Universitas Pendidikan Indonesia (UPI)',
                'jurusan' => 'Pendidikan Masyarakat',
                'nim_nis' => '2204511',
                'tgl_mulai' => now()->subMonths(2)->startOfMonth()->toDateString(),
                'tgl_selesai' => now()->addMonths(2)->endOfMonth()->toDateString(),
                'status_magang' => 'aktif',
                'pembimbing_lapangan' => 'Natasya Dwi Putri',
                'alamat' => 'Jl. Setiabudhi No. 229, Kota Bandung',
                'is_active_user' => 1,
            ],
            // 4. Siti Nabila Azzahra (UIN Sunan Gunung Djati Bandung)
            [
                'nik' => 'MGG004',
                'nama_lengkap' => 'Siti Nabila Azzahra',
                'email' => 'nabila.magang@pkbmpikat.com',
                'no_hp' => '085721001004',
                'asal_instansi' => 'UIN Sunan Gunung Djati Bandung',
                'jurusan' => 'Manajemen Pendidikan Islam',
                'nim_nis' => '1222010084',
                'tgl_mulai' => now()->subMonth()->startOfMonth()->toDateString(),
                'tgl_selesai' => now()->addMonths(3)->endOfMonth()->toDateString(),
                'status_magang' => 'aktif',
                'pembimbing_lapangan' => 'Dara Agstiana, M.Pd.',
                'alamat' => 'Jl. A.H. Nasution No. 105, Kota Bandung',
                'is_active_user' => 1,
            ],
            // 5. Dimas Aditya Nugraha (SMK Negeri 3 Bandung)
            [
                'nik' => 'MGG005',
                'nama_lengkap' => 'Dimas Aditya Nugraha',
                'email' => 'dimas.magang@pkbmpikat.com',
                'no_hp' => '085721001005',
                'asal_instansi' => 'SMK Negeri 3 Bandung',
                'jurusan' => 'Manajemen Perkantoran dan Layanan Bisnis',
                'nim_nis' => '202410092',
                'tgl_mulai' => now()->subMonths(5)->startOfMonth()->toDateString(),
                'tgl_selesai' => now()->subMonth()->endOfMonth()->toDateString(),
                'status_magang' => 'selesai',
                'pembimbing_lapangan' => 'Natasya Dwi Putri',
                'alamat' => 'Jl. Solontongan No. 10, Lengkong, Kota Bandung',
                'is_active_user' => 1,
            ],
        ];

        $hashedPassword = Hash::make('password123');

        foreach ($magangList as $item) {
            $user = User::updateOrCreate(
                ['nik' => $item['nik']],
                [
                    'username' => $item['nik'],
                    'nama_lengkap' => $item['nama_lengkap'],
                    'email' => $item['email'],
                    'password' => $hashedPassword,
                    'role' => 'magang',
                    'no_hp' => $item['no_hp'],
                    'is_active' => $item['is_active_user'],
                ]
            );

            Magang::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nim_nisn' => $item['nim_nis'],
                    'nama_lengkap' => $item['nama_lengkap'],
                    'no_hp' => $item['no_hp'],
                    'asal_instansi' => $item['asal_instansi'],
                    'jurusan' => $item['jurusan'],
                    'jurusan_prodi' => $item['jurusan'],
                    'tgl_mulai' => $item['tgl_mulai'],
                    'tgl_selesai' => $item['tgl_selesai'],
                    'tgl_mulai_magang' => $item['tgl_mulai'],
                    'tgl_selesai_magang' => $item['tgl_selesai'],
                    'status' => $item['status_magang'],
                    'pembimbing_lapangan' => $item['pembimbing_lapangan'],
                    'alamat' => $item['alamat'],
                ]
            );
        }
    }
}
