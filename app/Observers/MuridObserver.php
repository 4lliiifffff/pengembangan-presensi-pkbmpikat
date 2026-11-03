<?php

namespace App\Observers;

use App\Models\Murid;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class MuridObserver
{
    /**
     * Handle the Murid "created" event.
     * Otomatis membuatkan akun User dengan role 'murid' dan menghubungkan user_id.
     */
    public function created(Murid $murid): void
    {
        $this->syncUserAccount($murid);
    }

    /**
     * Handle the Murid "updated" event.
     * Otomatis menyinkronkan nama, kontak, dan status aktif akun User.
     */
    public function updated(Murid $murid): void
    {
        $this->syncUserAccount($murid);
    }

    /**
     * Handle the Murid "deleted" event.
     * Saat murid diarsipkan / soft delete, nonaktifkan akun User agar tidak bisa login.
     */
    public function deleted(Murid $murid): void
    {
        if ($murid->user) {
            $murid->user->updateQuietly([
                'is_active' => 0,
            ]);
        }
    }

    /**
     * Handle the Murid "restored" event.
     * Saat murid dipulihkan, aktifkan kembali akun jika status_murid adalah aktif.
     */
    public function restored(Murid $murid): void
    {
        if ($murid->user && $murid->status_murid === 'aktif') {
            $murid->user->updateQuietly([
                'is_active' => 1,
            ]);
        }
    }

    /**
     * Sinkronisasi atau buat akun User untuk model Murid.
     */
    protected function syncUserAccount(Murid $murid): void
    {
        $isActive = (! $murid->status_murid || $murid->status_murid === 'aktif') ? 1 : 0;

        // 1. Generate identitas resmi akun murid terstandarisasi
        $cleanNo = preg_replace('/[^a-zA-Z0-9]/', '', (string) $murid->no_absen) ?: (string) $murid->id;
        $mrdNik = 'MRD'.str_pad($cleanNo, 4, '0', STR_PAD_LEFT);
        $preferredNik = $mrdNik;
        $nis = $murid->nis ?: ($murid->nisn ?: $mrdNik);
        $email = Murid::generateOfficialEmail($murid->nama_murid, $nis, (int) $murid->no_absen);

        if ($murid->user_id) {
            $user = User::find($murid->user_id);
            if ($user) {
                $userUpdates = [
                    'nama_lengkap' => $murid->nama_murid,
                    'no_hp' => $murid->no_hp,
                    'is_active' => $isActive,
                ];

                // Selaraskan email resmi murid
                if ($user->email !== $email) {
                    $emailCollision = User::where('email', $email)->where('id', '!=', $user->id)->exists();
                    if (! $emailCollision) {
                        $userUpdates['email'] = $email;
                    }
                }

                $targetNik = $murid->nis ?: ($murid->nisn ?: (empty($user->nik) ? $mrdNik : null));
                if ($targetNik && $targetNik !== $user->nik) {
                    $collision = User::where('nik', $targetNik)->where('id', '!=', $user->id)->exists();
                    if (! $collision) {
                        $userUpdates['nik'] = $targetNik;
                    }
                }
                if (empty($user->username) && ! User::where('username', $preferredNik)->where('id', '!=', $user->id)->exists()) {
                    $userUpdates['username'] = $preferredNik;
                }

                $user->updateQuietly($userUpdates);

                return;
            }
        }

        // 2. Cek apakah NIK, Username, atau Email sudah terpakai oleh user lain
        $existingUserByEmail = User::where('email', $email)
            ->orWhere('email', 'murid'.strtolower($cleanNo).'@pkbmpikat.com')
            ->first();
        $existingUserByNik = User::where('nik', $preferredNik)
            ->orWhere('username', $preferredNik)
            ->orWhere('nik', $nis)
            ->first();

        if ($existingUserByEmail && in_array($existingUserByEmail->role, ['murid', 'siswa'])) {
            $user = $existingUserByEmail;
            $userUpdates = [
                'nama_lengkap' => $murid->nama_murid,
                'email' => $email,
                'no_hp' => $murid->no_hp,
                'role' => 'murid',
                'is_active' => $isActive,
            ];
            if (! User::where('nik', $preferredNik)->where('id', '!=', $user->id)->exists()) {
                $userUpdates['nik'] = $preferredNik;
            }
            if (! User::where('username', $preferredNik)->where('id', '!=', $user->id)->exists()) {
                $userUpdates['username'] = $preferredNik;
            }
            $user->updateQuietly($userUpdates);
        } elseif ($existingUserByNik && in_array($existingUserByNik->role, ['murid', 'siswa'])) {
            $user = $existingUserByNik;
            $userUpdates = [
                'nama_lengkap' => $murid->nama_murid,
                'email' => $email,
                'no_hp' => $murid->no_hp,
                'role' => 'murid',
                'is_active' => $isActive,
            ];
            if (! User::where('nik', $preferredNik)->where('id', '!=', $user->id)->exists()) {
                $userUpdates['nik'] = $preferredNik;
            }
            if (! User::where('username', $preferredNik)->where('id', '!=', $user->id)->exists()) {
                $userUpdates['username'] = $preferredNik;
            }
            $user->updateQuietly($userUpdates);
        } else {
            // Generate fallback email/nik jika terjadi collision
            $nik = $preferredNik;
            if (User::where('nik', $nik)->exists()) {
                $uniqueSuffix = $murid->id ? $murid->id : uniqid();
                $nik = 'MRD'.$cleanNo.'_'.$uniqueSuffix;
            }

            if (User::where('email', $email)->exists()) {
                $uniqueSuffix = $murid->id ? $murid->id : uniqid();
                $email = strtolower(explode('@', $email)[0]).'_'.$uniqueSuffix.'@pkbmpikat.com';
            }

            static $defaultPasswordHash = null;
            $defaultPasswordHash ??= Hash::make('password123');

            $user = User::create([
                'username' => $preferredNik,
                'nik' => $nik,
                'nama_lengkap' => $murid->nama_murid,
                'email' => $email,
                'password' => $defaultPasswordHash,
                'role' => 'murid',
                'no_hp' => $murid->no_hp,
                'is_active' => $isActive,
            ]);
        }

        // 3. Hubungkan foreign key user_id ke model Murid tanpa mentrigger infinite loop
        $murid->user_id = $user->id;
        $murid->saveQuietly();
    }
}
