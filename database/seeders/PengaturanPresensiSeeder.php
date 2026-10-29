<?php

namespace Database\Seeders;

use App\Models\PengaturanPresensi;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengaturanPresensiSeeder extends Seeder
{
    /**
     * Run the database seeds for Pengaturan Kebijakan Presensi PKBM Pikat.
     */
    public function run(): void
    {
        $adminUser = User::where('nik', 'KRY002')
            ->orWhere('role', 'admin')
            ->first();

        $existing = PengaturanPresensi::query()->latest('id')->first();

        $attributes = [
            'earliest_minutes' => 30,
            'tolerance_minutes' => 30,
            'early_checkout_minutes' => 10,
            'min_duration_minutes' => 60,
            'strict_schedule_gating' => true,
            'keterangan' => 'Kebijakan Standar Operasional Presensi PKBM Pikat Tahun Ajaran 2026/2027 (Toleransi Keterlambatan 30 Menit & Gating Jadwal Aktif).',
            'updated_by' => $adminUser?->id,
        ];

        if ($existing) {
            $existing->update($attributes);
        } else {
            PengaturanPresensi::create($attributes);
        }
    }
}
