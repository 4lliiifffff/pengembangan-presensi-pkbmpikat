<?php

namespace Database\Seeders;

use App\Models\JadwalSesi;
use App\Models\LokasiPresensi;
use App\Models\Murid;
use App\Models\PresensiMandiriMurid;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PresensiMandiriMuridSeeder extends Seeder
{
    /**
     * Run the database seeds for Presensi Harian Mandiri Murid (Terintegrasi dengan JadwalSesi & Murid Mandiri).
     */
    public function run(): void
    {
        $lokasiPusat = LokasiPresensi::where('tipe', 'pusat')->first() ?? LokasiPresensi::first();
        $lat = $lokasiPusat ? (float) $lokasiPusat->latitude : -6.9308526;
        $lng = $lokasiPusat ? (float) $lokasiPusat->longitude : 107.6074633;
        $koordinat = sprintf('%.6f, %.6f', $lat + 0.00003, $lng + 0.00002);

        // 1. Integrasikan Presensi Mandiri Murid untuk seluruh JadwalSesi yang telah selesai
        $sesiSelesaiList = JadwalSesi::where('status', 'selesai')->get();

        foreach ($sesiSelesaiList as $idx => $sesi) {
            $lokasi = $sesi->lokasiPresensi ?? $lokasiPusat;
            $tgl = $sesi->tanggal_rencana->format('Y-m-d');

            $jamMasukRencana = Carbon::parse($tgl.' '.$sesi->jam_masuk_rencana);
            $jamPulangRencana = Carbon::parse($tgl.' '.$sesi->jam_pulang_rencana);

            $isTerlambat = ($idx % 8 === 5);
            $menitTerlambat = $isTerlambat ? 32 : 0;

            $presensiMurid = PresensiMandiriMurid::updateOrCreate(
                [
                    'murid_id' => $sesi->murid_id,
                    'tgl_presensi' => $tgl,
                ],
                [
                    'lokasi_presensi_id' => $lokasi?->id,
                    'jam_masuk' => $isTerlambat
                        ? $jamMasukRencana->copy()->addMinutes($menitTerlambat)->format('H:i:s')
                        : $jamMasukRencana->copy()->addMinutes(2)->format('H:i:s'),
                    'jam_pulang' => $jamPulangRencana->copy()->addMinutes(5)->format('H:i:s'),
                    'foto_masuk' => 'dummy/presensi_murid_masuk.jpg',
                    'foto_pulang' => 'dummy/presensi_murid_pulang.jpg',
                    'lokasi_masuk' => $koordinat,
                    'lokasi_pulang' => $koordinat,
                    'lokasi_akurasi' => 10.20,
                    'is_mocked' => false,
                    'status' => 'hadir',
                    'status_kehadiran' => $isTerlambat ? 'terlambat' : 'tepat_waktu',
                    'menit_keterlambatan' => $menitTerlambat,
                ]
            );

            // Tautkan balik ke JadwalSesi.presensi_murid_id
            if ($sesi->presensi_murid_id !== $presensiMurid->id) {
                $sesi->update([
                    'presensi_murid_id' => $presensiMurid->id,
                    'status_kehadiran_murid' => 'hadir',
                ]);
            }
        }

        // 2. Presensi Mandiri untuk Murid Program Mandiri (tutor_id = null, misal no_absen 13 & 15)
        $muridMandiriList = Murid::whereIn('no_absen', [13, 15])->get();
        $tanggalMandiriList = [
            now()->subDays(3)->toDateString(),
            now()->subDays(1)->toDateString(),
            now()->toDateString(),
        ];

        foreach ($muridMandiriList as $murid) {
            foreach ($tanggalMandiriList as $dIdx => $tgl) {
                PresensiMandiriMurid::updateOrCreate(
                    [
                        'murid_id' => $murid->id,
                        'tgl_presensi' => $tgl,
                    ],
                    [
                        'lokasi_presensi_id' => $lokasiPusat?->id,
                        'jam_masuk' => '09:05:00',
                        'jam_pulang' => ($dIdx === 2) ? '11:30:00' : '11:15:00',
                        'foto_masuk' => 'dummy/presensi_murid_mandiri_masuk.jpg',
                        'foto_pulang' => 'dummy/presensi_murid_mandiri_pulang.jpg',
                        'lokasi_masuk' => $koordinat,
                        'lokasi_pulang' => $koordinat,
                        'lokasi_akurasi' => 11.40,
                        'is_mocked' => false,
                        'status' => 'hadir',
                        'status_kehadiran' => 'tepat_waktu',
                        'menit_keterlambatan' => 0,
                    ]
                );
            }
        }
    }
}
