<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['nik' => 'KRY002'],
            [
                'username' => 'KRY002',
                'nama_lengkap' => 'Natasya Dwi Putri',
                'email' => 'natasya.putri@pkbmpikat.com',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'no_hp' => '081234567802',
                'is_active' => 1,
            ]
        );

        if (Schema::hasTable('admin') || Schema::hasTable('admins')) {
            Admin::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nik' => $user->nik,
                    'nama_lengkap' => $user->nama_lengkap,
                    'email' => $user->email,
                    'no_hp' => $user->no_hp,
                    'foto' => $user->foto,
                ]
            );
        }

        // Akun fallback admin lama dinonaktifkan agar database hanya memuat akun administrator riil
        // User::updateOrCreate(
        //     ['nik' => '12345'],
        //     [
        //         'nama_lengkap' => 'Admin PKBM Pikat',
        //         'email' => 'admin@pkbmpikat.com',
        //         'password' => Hash::make('password123'),
        //         'role' => 'admin',
        //         'no_hp' => '081511112222',
        //         'is_active' => 1,
        //     ]
        // );
    }
}
