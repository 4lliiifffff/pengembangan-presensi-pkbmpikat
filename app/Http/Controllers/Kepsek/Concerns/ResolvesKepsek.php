<?php

namespace App\Http\Controllers\Kepsek\Concerns;

use App\Models\KepalaSekolah;
use Illuminate\Support\Facades\Schema;

trait ResolvesKepsek
{
    protected function resolveKepsek(): ?KepalaSekolah
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $kepsek = KepalaSekolah::where('user_id', $user->id)->first();
        if ($kepsek) {
            return $kepsek;
        }

        $nik = (string) ($user->nik ?? '');
        $email = (string) ($user->email ?? '');
        $tableName = (new KepalaSekolah)->getTable();
        $hasNik = Schema::hasColumn($tableName, 'nik');
        $hasEmail = Schema::hasColumn($tableName, 'email');

        if (($hasNik && $nik !== '') || ($hasEmail && $email !== '')) {
            $kepsek = KepalaSekolah::query()
                ->whereNull('user_id')
                ->where(function ($q) use ($nik, $email, $hasNik, $hasEmail) {
                    if ($hasNik && $nik !== '') {
                        $q->where('nik', $nik);
                    }
                    if ($hasEmail && $email !== '') {
                        $q->orWhere('email', $email);
                    }
                })
                ->first();
        }

        if ($kepsek) {
            $kepsek->user_id = $user->id;
            $kepsek->save();

            return $kepsek;
        }

        if ($nik === '' && $email === '') {
            return null;
        }

        $name = (string) (($user->nama_lengkap ?? $user->name) ?? 'Kepala Sekolah');
        $genEmail = $email ?: strtolower(preg_replace('/\s+/', '', $nik)).'@local.test';

        $payload = [
            'user_id' => $user->id,
            'nama_lengkap' => $name,
            'email' => $genEmail,
            'no_hp' => $user->no_hp ?? null,
            'foto' => $user->foto ?? null,
        ];

        if ($hasNik) {
            $payload['nik'] = $nik ?: ('KEPSEK-'.$user->id);
        }

        return KepalaSekolah::create($payload);
    }
}
