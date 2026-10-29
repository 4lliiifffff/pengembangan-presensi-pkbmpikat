<?php

namespace Database\Seeders;

use App\Models\JadwalSesi;
use App\Models\LokasiPresensi;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PresensiKbmSeeder extends Seeder
{
    /**
     * Run the database seeds for Realisasi Presensi KBM Tutor (Terintegrasi dengan JadwalSesi & KategoriTutorial).
     */
    public function run(): void
    {
        $defaultLokasi = LokasiPresensi::where('tipe', 'pusat')->first() ?? LokasiPresensi::first();

        $sesiSelesaiList = JadwalSesi::with(['kategoriTutorial', 'lokasiPresensi', 'jadwalKerja'])
            ->where('status', 'selesai')
            ->orderBy('tanggal_rencana')
            ->orderBy('jam_masuk_rencana')
            ->get();

        foreach ($sesiSelesaiList as $idx => $sesi) {
            $kategori = $sesi->kategoriTutorial;
            $lokasi = $sesi->lokasiPresensi ?? $defaultLokasi;

            $isOnline = $kategori && $kategori->jenis_layanan === 'dl';
            $moda = $isOnline ? 'online' : 'sekolah';
            $linkDaring = $isOnline ? 'https://meet.google.com/pkm-pikat-kbm' : null;

            $kodePertemuan = sprintf(
                'KBM-%s-T%d-%s',
                str_replace('-', '', (string) $sesi->tanggal_rencana->format('Y-m-d')),
                $sesi->tutor_id,
                substr(str_replace(':', '', (string) $sesi->jam_masuk_rencana), 0, 4)
            );

            // Variasi ketepatan waktu (mayoritas tepat waktu, beberapa terlambat ringan)
            $isTerlambat = ($idx % 7 === 4);
            $menitTerlambat = $isTerlambat ? 35 : 0;
            $statusKehadiran = $isTerlambat ? 'terlambat' : 'tepat_waktu';

            $jamMulaiRencana = Carbon::parse($sesi->tanggal_rencana->format('Y-m-d').' '.$sesi->jam_masuk_rencana);
            $jamPulangRencana = Carbon::parse($sesi->tanggal_rencana->format('Y-m-d').' '.$sesi->jam_pulang_rencana);

            $jamMulaiAktual = $isTerlambat
                ? $jamMulaiRencana->copy()->addMinutes($menitTerlambat)->format('H:i:s')
                : $jamMulaiRencana->copy()->addMinutes(5)->format('H:i:s');

            $jamSelesaiAktual = $jamPulangRencana->copy()->addMinutes(3)->format('H:i:s');

            $lat = $lokasi ? (float) $lokasi->latitude : -6.9308526;
            $lng = $lokasi ? (float) $lokasi->longitude : 107.6074633;
            $koordinat = sprintf('%.6f, %.6f', $lat + 0.00005, $lng - 0.00004);

            $presensi = Presensi::updateOrCreate(
                [
                    'tutor_id' => $sesi->tutor_id,
                    'murid_id' => $sesi->murid_id,
                    'tgl_presensi' => $sesi->tanggal_rencana->format('Y-m-d'),
                    'jadwal_sesi_id' => $sesi->id,
                ],
                [
                    'lokasi_presensi_id' => $lokasi?->id,
                    'kategori_tutorial_id' => $kategori?->id,
                    'jadwal_kerja_id' => $sesi->jadwal_kerja_id,
                    'kode_pertemuan' => $kodePertemuan,
                    'moda_pembelajaran' => $moda,
                    'link_daring' => $linkDaring,
                    'durasi_pilihan' => (float) ($sesi->durasi_jam ?? $kategori?->durasi_jam ?? 2.0),
                    'nominal_honor_snapshot' => (float) ($kategori?->nominal_honor ?? 75000),
                    'is_flat_pertemuan_snapshot' => (bool) ($kategori?->is_flat_pertemuan ?? false),
                    'jam_mulai' => $jamMulaiAktual,
                    'jam_selesai' => $jamSelesaiAktual,
                    'foto_mulai' => 'dummy/presensi_tutor_masuk.jpg',
                    'foto_selesai' => 'dummy/presensi_tutor_pulang.jpg',
                    'lokasi_mulai' => $koordinat,
                    'lokasi_selesai' => $koordinat,
                    'lokasi_akurasi' => 12.50,
                    'is_mocked' => false,
                    'status' => 'hadir',
                    'shift_nama' => $sesi->jadwalKerja?->nama_shift ?? 'Shift Reguler KBM',
                    'status_kehadiran' => $statusKehadiran,
                    'menit_keterlambatan' => $menitTerlambat,
                ]
            );

            // Sinkronkan balik presensi_id pada JadwalSesi agar relasi 2 arah utuh
            if ($sesi->presensi_id !== $presensi->id) {
                $sesi->update([
                    'presensi_id' => $presensi->id,
                    'status_kehadiran_murid' => 'hadir',
                ]);
            }
        }
    }
}
