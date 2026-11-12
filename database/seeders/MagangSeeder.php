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
                'jurusan' => 'Teknologi Informasi dan Komputer',
                'nim_nis' => '10111033',
                'tgl_mulai' => '2026-08-03',
                'tgl_selesai' => '2027-01-08',
                'status_magang' => 'aktif',
                'pembimbing_lapangan' => 'Dara Agstiana, M.Pd',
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
                'jurusan' => 'Teknologi Informasi dan Komputer',
                'nim_nis' => '10111042',
                'tgl_mulai' => '2026-08-03',
                'tgl_selesai' => '2027-01-08',
                'status_magang' => 'aktif',
                'pembimbing_lapangan' => 'Dara Agstiana, M.Pd',
                'alamat' => 'Subang, Jawa Barat',
                'is_active_user' => 1,
            ],
        ];

        $hashedPassword = Hash::make('password123');

        foreach ($magangList as $item) {
            $matchedUsers = User::where('nik', $item['nik'])
                ->orWhere('username', $item['nik'])
                ->orWhere('email', $item['email'])
                ->orWhere('nik', $item['nim_nis'])
                ->orWhere('username', $item['nim_nis'])
                ->orderByRaw('CASE WHEN nik = ? THEN 0 WHEN email = ? THEN 1 ELSE 2 END', [$item['nik'], $item['email']])
                ->get();

            $user = $matchedUsers->first();

            if ($matchedUsers->count() > 1) {
                foreach ($matchedUsers->slice(1) as $duplicateUser) {
                    if (Magang::where('user_id', $user->id)->exists()) {
                        Magang::where('user_id', $duplicateUser->id)->delete();
                    } else {
                        Magang::where('user_id', $duplicateUser->id)->update(['user_id' => $user->id]);
                    }
                    $duplicateUser->delete();
                }
            }

            $userAttributes = [
                'nik' => $item['nik'],
                'username' => $item['nik'],
                'nama_lengkap' => $item['nama_lengkap'],
                'email' => $item['email'],
                'password' => $hashedPassword,
                'role' => 'magang',
                'no_hp' => $item['no_hp'],
                'is_active' => $item['is_active_user'],
            ];

            if ($user) {
                $user->update($userAttributes);
            } else {
                $user = User::create($userAttributes);
            }

            $matchedMagangs = Magang::where('user_id', $user->id)
                ->orWhere('nim_nisn', $item['nim_nis'])
                ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$user->id])
                ->get();

            $magang = $matchedMagangs->first();

            if ($matchedMagangs->count() > 1) {
                foreach ($matchedMagangs->slice(1) as $duplicateMagang) {
                    $duplicateMagang->delete();
                }
            }

            $magangAttributes = [
                'user_id' => $user->id,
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
            ];

            if ($magang) {
                $magang->update($magangAttributes);
            } else {
                Magang::create($magangAttributes);
            }
        }

        // Hapus data magang & user akun magang di luar Alif & Zeldi
        $validNiks = array_column($magangList, 'nik');
        $obsoleteMagangUsers = User::where('role', 'magang')->whereNotIn('nik', $validNiks)->get();
        foreach ($obsoleteMagangUsers as $obsolete) {
            Magang::where('user_id', $obsolete->id)->delete();
            $obsolete->delete();
        }
    }
}
