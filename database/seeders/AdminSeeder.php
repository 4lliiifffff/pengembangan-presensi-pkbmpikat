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
        $nik = 'KRY002';
        $email = 'natasya.putri@pkbmpikat.com';

        $matchedUsers = User::where('nik', $nik)
            ->orWhere('username', $nik)
            ->orWhere('email', $email)
            ->orderByRaw('CASE WHEN nik = ? THEN 0 WHEN email = ? THEN 1 ELSE 2 END', [$nik, $email])
            ->get();

        $user = $matchedUsers->first();

        if ($matchedUsers->count() > 1) {
            foreach ($matchedUsers->slice(1) as $duplicateUser) {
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
            'nik' => $nik,
            'username' => $nik,
            'nama_lengkap' => 'Natasya Dwi Putri',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'no_hp' => '081234567802',
            'is_active' => 1,
        ];

        if ($user) {
            $user->update($userAttributes);
        } else {
            $user = User::create($userAttributes);
        }

        if (Schema::hasTable('admin') || Schema::hasTable('admins')) {
            $matchedAdmins = Admin::where('user_id', $user->id)
                ->orWhere('nik', $user->nik)
                ->orWhere('email', $user->email)
                ->orderByRaw('CASE WHEN user_id = ? THEN 0 WHEN nik = ? THEN 1 ELSE 2 END', [$user->id, $user->nik])
                ->get();

            $admin = $matchedAdmins->first();

            if ($matchedAdmins->count() > 1) {
                foreach ($matchedAdmins->slice(1) as $duplicateAdmin) {
                    $duplicateAdmin->delete();
                }
            }

            $adminAttributes = [
                'user_id' => $user->id,
                'nik' => $user->nik,
                'nama_lengkap' => $user->nama_lengkap,
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'foto' => $user->foto,
            ];

            if ($admin) {
                $admin->update($adminAttributes);
            } else {
                Admin::create($adminAttributes);
            }
        }
    }
}
