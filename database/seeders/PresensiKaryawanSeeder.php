<?php

namespace Database\Seeders;

use App\Models\JadwalKerja;
use App\Models\LokasiPresensi;
use App\Models\PresensiKaryawan;
use App\Models\User;
use Illuminate\Database\Seeder;

class PresensiKaryawanSeeder extends Seeder
{
    /**
     * Run the database seeds for Presensi Operasional Karyawan Tetap, Staf Admin, & Peserta Magang.
     */
    public function run(): void
    {
        $lokasiPusat = LokasiPresensi::where('tipe', 'pusat')->first() ?? LokasiPresensi::first();
        $shiftKantor = JadwalKerja::where('kode_shift', 'kantor_reguler')->first()
            ?? JadwalKerja::where('kode_shift', 'pagi')->first();
        $shiftPagiMagang = JadwalKerja::where('kode_shift', 'pagi')->first();
        $shiftSiangMagang = JadwalKerja::where('kode_shift', 'siang')->first() ?? $shiftPagiMagang;

        $lat = $lokasiPusat ? (float) $lokasiPusat->latitude : -6.9308526;
        $lng = $lokasiPusat ? (float) $lokasiPusat->longitude : 107.6074633;
        $koordinat = sprintf('%.6f, %.6f', $lat + 0.00002, $lng - 0.00003);

        // Ambil akun Karyawan Tetap (Kepsek, Admin, Tutor Tetap) dan Peserta Magang Aktif
        $pesertaPresensi = [
            [
                'user' => User::where('nik', 'KRY001')->first(), // Dara Agstiana (Kepala Sekolah)
                'shift' => $shiftKantor,
                'jam_mulai_normal' => '07:52:00',
                'jam_selesai_normal' => '16:10:00',
            ],
            [
                'user' => User::where('nik', 'KRY002')->first(), // Natasya Dwi Putri (Admin)
                'shift' => $shiftKantor,
                'jam_mulai_normal' => '07:55:00',
                'jam_selesai_normal' => '16:05:00',
            ],
            [
                'user' => User::where('nik', 'TTR001')->first(), // Sendi Lestari (Tutor / Pegawai Tetap)
                'shift' => $shiftKantor,
                'jam_mulai_normal' => '08:05:00',
                'jam_selesai_normal' => '16:02:00',
            ],
            [
                'user' => User::where('nik', 'MGG001')->first(), // Muhamad Alif Nur Rohman (Magang POLSUB - Shift Pagi)
                'shift' => $shiftPagiMagang,
                'jam_mulai_normal' => '08:50:00',
                'jam_selesai_normal' => '15:05:00',
            ],
            [
                'user' => User::where('nik', 'MGG002')->first(), // Muhamad Zeldi Fadilillah (Magang POLSUB - Shift Siang)
                'shift' => $shiftSiangMagang,
                'jam_mulai_normal' => '11:55:00',
                'jam_selesai_normal' => '17:04:00',
            ],
        ];

        $tanggalKerjaList = [
            now()->subDays(4)->toDateString(),
            now()->subDays(3)->toDateString(),
            now()->subDays(2)->toDateString(),
            now()->subDays(1)->toDateString(),
            now()->toDateString(),
        ];

        foreach ($pesertaPresensi as $pIdx => $peserta) {
            $user = $peserta['user'];
            $shift = $peserta['shift'];

            if (! $user) {
                continue;
            }

            foreach ($tanggalKerjaList as $dIdx => $tgl) {
                // Simulasi 1 kali keterlambatan ringan pada peserta magang di hari ke-3
                $isTerlambat = ($pIdx === 3 && $dIdx === 2);
                $menitTerlambat = $isTerlambat ? 38 : 0;
                $jamMulai = $isTerlambat ? '09:38:00' : $peserta['jam_mulai_normal'];

                PresensiKaryawan::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'tgl_presensi' => $tgl,
                    ],
                    [
                        'lokasi_presensi_id' => $lokasiPusat?->id,
                        'jadwal_kerja_id' => $shift?->id,
                        'shift_nama' => $shift?->nama_shift ?? 'Shift Operasional',
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $peserta['jam_selesai_normal'],
                        'foto_mulai' => 'dummy/presensi_karyawan_masuk.jpg',
                        'foto_selesai' => 'dummy/presensi_karyawan_pulang.jpg',
                        'lokasi_mulai' => $koordinat,
                        'lokasi_selesai' => $koordinat,
                        'status' => 'hadir',
                        'status_kehadiran' => $isTerlambat ? 'terlambat' : 'tepat_waktu',
                        'menit_keterlambatan' => $menitTerlambat,
                    ]
                );
            }
        }
    }
}
