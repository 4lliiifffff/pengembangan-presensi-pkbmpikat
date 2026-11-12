<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\KepalaSekolah;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class KaryawanSeeder extends Seeder
{
    /**
     * Run the database seeds for 9 Karyawan/Tutor + Tutor Dani pendamping.
     */
    public function run(): void
    {
        $karyawanList = [
            // 1. Dara Agstiana, M.Pd. (Kepala Sekolah / Pegawai Tetap >6 Tahun)
            [
                'nik' => 'KRY001',
                'nama_lengkap' => 'Dara Agstiana, M.Pd.',
                'email' => 'dara.agstiana@pkbmpikat.com',
                'role' => 'kepala_sekolah',
                'no_hp' => '081234567801',
                'jabatan' => 'Kepala PKBM / Pegawai Tetap',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 2. Natasya Dwi Putri (Admin / Pegawai Tetap >2 Tahun)
            [
                'nik' => 'KRY002',
                'nama_lengkap' => 'Natasya Dwi Putri',
                'email' => 'natasya.putri@pkbmpikat.com',
                'role' => 'admin',
                'no_hp' => '081234567802',
                'jabatan' => 'Staf Administrasi / Pegawai Tetap',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 3. Sendi Lestari, S.Pd. (Kak Sendi - Tutor Tetap >6 Tahun)
            [
                'nik' => 'TTR001',
                'nama_lengkap' => 'Sendi Lestari, S.Pd.',
                'email' => 'sendi.lestari@pkbmpikat.com',
                'role' => 'tutor',
                'no_hp' => '081234567803',
                'jabatan' => 'Tutor / Pegawai Tetap',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 4. Muhammad Nailul Fathul Wafiq, S.Hub.Int. (Kak Nailul - Tutor Kontrak >1 Tahun)
            [
                'nik' => 'TTR002',
                'nama_lengkap' => 'Muhammad Nailul Fathul Wafiq, S.Hub.Int.',
                'email' => 'nailul.wafiq@pkbmpikat.com',
                'role' => 'tutor',
                'no_hp' => '081234567804',
                'jabatan' => 'Tutor / Pegawai Kontrak',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 5. Wina Karlina, S.Pd. (Kak Wina - Tutor Kontrak >1 Tahun)
            [
                'nik' => 'TTR003',
                'nama_lengkap' => 'Wina Karlina, S.Pd.',
                'email' => 'wina.karlina@pkbmpikat.com',
                'role' => 'tutor',
                'no_hp' => '081234567805',
                'jabatan' => 'Tutor / Pegawai Kontrak',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 6. Inka Purnamasari, S.Hum. (Kak Inka - Tutor Kontrak >1 Tahun)
            [
                'nik' => 'TTR004',
                'nama_lengkap' => 'Inka Purnamasari, S.Hum.',
                'email' => 'inka.purnamasari@pkbmpikat.com',
                'role' => 'tutor',
                'no_hp' => '081234567806',
                'jabatan' => 'Tutor / Pegawai Kontrak',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 7. Lestary Jungjunan Effendy, S.Li. (Kak Tary - Tutor Kontrak >1 Tahun)
            [
                'nik' => 'TTR005',
                'nama_lengkap' => 'Lestary Jungjunan Effendy, S.Li.',
                'email' => 'lestary.effendy@pkbmpikat.com',
                'role' => 'tutor',
                'no_hp' => '081234567807',
                'jabatan' => 'Tutor / Pegawai Kontrak',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 8. Maura Husnu Salma, S.Sos. (Kak Maura - Tutor Kontrak 1 Bulan)
            [
                'nik' => 'TTR006',
                'nama_lengkap' => 'Maura Husnu Salma, S.Sos.',
                'email' => 'maura.salma@pkbmpikat.com',
                'role' => 'tutor',
                'no_hp' => '081234567808',
                'jabatan' => 'Tutor / Pegawai Kontrak',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 9. Nova Arzazi, S.Pd. (Kak Nova - Tutor Kontrak 1 Bulan)
            [
                'nik' => 'TTR007',
                'nama_lengkap' => 'Nova Arzazi, S.Pd.',
                'email' => 'nova.arzazi@pkbmpikat.com',
                'role' => 'tutor',
                'no_hp' => '081234567809',
                'jabatan' => 'Tutor / Pegawai Kontrak',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            // 10. Dani Ramdhani, S.Pd. (Kak Dani - Tutor Pendamping Khusus)
            [
                'nik' => 'TTR008',
                'nama_lengkap' => 'Dani Ramdhani, S.Pd.',
                'email' => 'dani.ramdhani@pkbmpikat.com',
                'role' => 'tutor',
                'no_hp' => '081234567810',
                'jabatan' => 'Tutor Pendamping / Pegawai Kontrak',
                'alamat' => 'Bandung, Jawa Barat',
            ],
        ];

        $hashedPassword = Hash::make('password123');

        foreach ($karyawanList as $item) {
            // 1. Buat / Perbarui Akun User Login (aman terhadap duplikasi email/username/nik)
            $matchedUsers = User::where('nik', $item['nik'])
                ->orWhere('username', $item['nik'])
                ->orWhere('email', $item['email'])
                ->orderByRaw('CASE WHEN nik = ? THEN 0 WHEN email = ? THEN 1 ELSE 2 END', [$item['nik'], $item['email']])
                ->get();

            $user = $matchedUsers->first();

            if ($matchedUsers->count() > 1) {
                foreach ($matchedUsers->slice(1) as $duplicateUser) {
                    if (Tutor::where('user_id', $user->id)->exists()) {
                        Tutor::where('user_id', $duplicateUser->id)->delete();
                    } else {
                        Tutor::where('user_id', $duplicateUser->id)->update(['user_id' => $user->id]);
                    }

                    if (Schema::hasTable('kepala_sekolah') || Schema::hasTable('kepala__sekolahs')) {
                        if (KepalaSekolah::where('user_id', $user->id)->exists()) {
                            KepalaSekolah::where('user_id', $duplicateUser->id)->delete();
                        } else {
                            KepalaSekolah::where('user_id', $duplicateUser->id)->update(['user_id' => $user->id]);
                        }
                    }

                    if (Schema::hasTable('admin') || Schema::hasTable('admins')) {
                        if (Admin::where('user_id', $user->id)->exists()) {
                            Admin::where('user_id', $duplicateUser->id)->delete();
                        } else {
                            Admin::where('user_id', $duplicateUser->id)->update(['user_id' => $user->id]);
                        }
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
                'role' => $item['role'],
                'no_hp' => $item['no_hp'],
                'is_active' => 1,
            ];

            if ($user) {
                $user->update($userAttributes);
            } else {
                $user = User::create($userAttributes);
            }

            // 2. Sinkronkan ke Profil Tabel Terkait sesuai Role
            if ($item['role'] === 'tutor') {
                $matchedTutors = Tutor::where('user_id', $user->id)
                    ->orWhere('nik', $item['nik'])
                    ->orWhere('email', $item['email'])
                    ->orderByRaw('CASE WHEN user_id = ? THEN 0 WHEN nik = ? THEN 1 ELSE 2 END', [$user->id, $item['nik']])
                    ->get();

                $tutor = $matchedTutors->first();
                if ($matchedTutors->count() > 1) {
                    foreach ($matchedTutors->slice(1) as $duplicateTutor) {
                        $duplicateTutor->delete();
                    }
                }

                $tutorAttributes = [
                    'user_id' => $user->id,
                    'nik' => $item['nik'],
                    'nama_lengkap' => $item['nama_lengkap'],
                    'email' => $item['email'],
                    'jabatan' => $item['jabatan'],
                    'no_hp' => $item['no_hp'],
                    'alamat' => $item['alamat'],
                ];

                if ($tutor) {
                    $tutor->update($tutorAttributes);
                } else {
                    Tutor::create($tutorAttributes);
                }
            } elseif ($item['role'] === 'kepala_sekolah' && (Schema::hasTable('kepala_sekolah') || Schema::hasTable('kepala__sekolahs'))) {
                $matchedKepseks = KepalaSekolah::where('user_id', $user->id)
                    ->orWhere('nik', $item['nik'])
                    ->orWhere('email', $item['email'])
                    ->orderByRaw('CASE WHEN user_id = ? THEN 0 WHEN nik = ? THEN 1 ELSE 2 END', [$user->id, $item['nik']])
                    ->get();

                $kepsek = $matchedKepseks->first();
                if ($matchedKepseks->count() > 1) {
                    foreach ($matchedKepseks->slice(1) as $duplicateKepsek) {
                        $duplicateKepsek->delete();
                    }
                }

                $kepsekAttributes = [
                    'user_id' => $user->id,
                    'nik' => $item['nik'],
                    'nama_lengkap' => $item['nama_lengkap'],
                    'email' => $item['email'],
                    'no_hp' => $item['no_hp'],
                ];

                if ($kepsek) {
                    $kepsek->update($kepsekAttributes);
                } else {
                    KepalaSekolah::create($kepsekAttributes);
                }
            } elseif ($item['role'] === 'admin' && (Schema::hasTable('admin') || Schema::hasTable('admins'))) {
                $matchedAdmins = Admin::where('user_id', $user->id)
                    ->orWhere('nik', $item['nik'])
                    ->orWhere('email', $item['email'])
                    ->orderByRaw('CASE WHEN user_id = ? THEN 0 WHEN nik = ? THEN 1 ELSE 2 END', [$user->id, $item['nik']])
                    ->get();

                $admin = $matchedAdmins->first();
                if ($matchedAdmins->count() > 1) {
                    foreach ($matchedAdmins->slice(1) as $duplicateAdmin) {
                        $duplicateAdmin->delete();
                    }
                }

                $adminAttributes = [
                    'user_id' => $user->id,
                    'nik' => $item['nik'],
                    'nama_lengkap' => $item['nama_lengkap'],
                    'email' => $item['email'],
                    'no_hp' => $item['no_hp'],
                ];

                if ($admin) {
                    $admin->update($adminAttributes);
                } else {
                    Admin::create($adminAttributes);
                }
            }
        }
    }
}
