<?php

namespace Database\Seeders;

use App\Models\KategoriTutorial;
use App\Models\LokasiPresensi;
use App\Models\Murid;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengajuanIzinDanLupaLaporSeeder extends Seeder
{
    /**
     * Run the database seeds for Pengajuan Izin/Sakit & Pengajuan Lupa Lapor Tutor (Saling Terintegrasi).
     */
    public function run(): void
    {
        $kepsekUser = User::where('nik', 'KRY001')
            ->orWhere('role', 'kepala_sekolah')
            ->first();

        $lokasiPusat = LokasiPresensi::where('tipe', 'pusat')->first() ?? LokasiPresensi::first();
        $katKomunitas = KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('is_abk', false)
            ->where('is_gabungan', false)
            ->first();

        $tutorWina = Tutor::where('nik', 'TTR003')->first();
        $tutorInka = Tutor::where('nik', 'TTR004')->first();
        $tutorMaura = Tutor::where('nik', 'TTR006')->first();
        $tutorNailul = Tutor::where('nik', 'TTR002')->first();
        $tutorNova = Tutor::where('nik', 'TTR007')->first();

        // 1. Seed Pengajuan Izin & Sakit Tutor (3 Status: disetujui, pending, ditolak)
        $izinList = [
            [
                'tutor' => $tutorWina,
                'jenis' => 'sakit',
                'tgl_mulai' => now()->subDays(6)->toDateString(),
                'tgl_selesai' => now()->subDays(5)->toDateString(),
                'alasan' => 'Istirahat medis karena demam dan radang tenggorokan sesuai surat keterangan dokter klinik.',
                'dokumen_surat' => 'dummy/surat_dokter_wina.pdf',
                'status' => 'disetujui',
                'disetujui_oleh' => $kepsekUser?->id,
                'catatan_verifikasi' => 'Disetujui oleh Kepala PKBM. Semoga lekas pulih, jadwal sesi telah disesuaikan.',
            ],
            [
                'tutor' => $tutorInka,
                'jenis' => 'izin',
                'tgl_mulai' => now()->addDays(3)->toDateString(),
                'tgl_selesai' => now()->addDays(3)->toDateString(),
                'alasan' => 'Menghadiri kegiatan wisuda pascasarjana keluarga inti di Bandung.',
                'dokumen_surat' => 'dummy/surat_izin_inka.pdf',
                'status' => 'pending',
                'disetujui_oleh' => null,
                'catatan_verifikasi' => null,
            ],
            [
                'tutor' => $tutorMaura,
                'jenis' => 'izin',
                'tgl_mulai' => now()->subDays(10)->toDateString(),
                'tgl_selesai' => now()->subDays(9)->toDateString(),
                'alasan' => 'Permohonan izin keperluan pribadi di luar kota pada hari ujian modul.',
                'dokumen_surat' => null,
                'status' => 'ditolak',
                'disetujui_oleh' => $kepsekUser?->id,
                'catatan_verifikasi' => 'Mohon maaf belum dapat disetujui karena bertepatan dengan jadwal evaluasi rombel Paket C.',
            ],
        ];

        foreach ($izinList as $item) {
            if (! $item['tutor']) {
                continue;
            }

            PengajuanIzinSakit::updateOrCreate(
                [
                    'tutor_id' => $item['tutor']->id,
                    'jenis' => $item['jenis'],
                    'tgl_mulai' => $item['tgl_mulai'],
                ],
                [
                    'tgl_selesai' => $item['tgl_selesai'],
                    'alasan' => $item['alasan'],
                    'dokumen_surat' => $item['dokumen_surat'],
                    'status' => $item['status'],
                    'disetujui_oleh' => $item['disetujui_oleh'],
                    'catatan_verifikasi' => $item['catatan_verifikasi'],
                ]
            );
        }

        // 2. Seed Pengajuan Lupa Lapor (Retroactive Attendance: disetujui -> otomatis sinkron ke tabel Presensi, pending, ditolak)
        $muridNailul = Murid::where('no_absen', 18)->first() ?? Murid::first();
        $muridWina = Murid::where('no_absen', 16)->first() ?? Murid::first();
        $muridNova = Murid::where('no_absen', 26)->first() ?? Murid::first();

        $lupaLaporList = [
            [
                'tutor' => $tutorNailul,
                'murid' => $muridNailul,
                'tanggal' => now()->subDays(5)->toDateString(),
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '15:00:00',
                'alasan' => 'Kendala baterai perangkat habis saat sesi pendampingan berlangsung sehingga lupa menekan tombol Clock-Out.',
                'status' => 'disetujui',
                'catatan_kepsek' => 'Diverifikasi bersama wali murid bahwa sesi KBM telah terlaksana penuh 2 jam.',
            ],
            [
                'tutor' => $tutorWina,
                'murid' => $muridWina,
                'tanggal' => now()->subDays(1)->toDateString(),
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '11:00:00',
                'alasan' => 'Gangguan jaringan internet seluler di sekitar lokasi belajar saat hendak unggah swafoto presensi.',
                'status' => 'pending',
                'catatan_kepsek' => null,
            ],
            [
                'tutor' => $tutorNova,
                'murid' => $muridNova,
                'tanggal' => now()->subDays(8)->toDateString(),
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '11:00:00',
                'alasan' => 'Pengajuan susulan sesi tambahan tanpa konfirmasi jadwal pengganti terlebih dahulu.',
                'status' => 'ditolak',
                'catatan_kepsek' => 'Ditolak karena tidak tercatat dalam agenda jadwal rutin maupun pengajuan sesi pengganti.',
            ],
        ];

        foreach ($lupaLaporList as $item) {
            if (! $item['tutor'] || ! $item['murid']) {
                continue;
            }

            $lupaLapor = PengajuanLupaLapor::updateOrCreate(
                [
                    'tutor_id' => $item['tutor']->id,
                    'murid_id' => $item['murid']->id,
                    'tanggal' => $item['tanggal'],
                ],
                [
                    'jam_mulai' => $item['jam_mulai'],
                    'jam_selesai' => $item['jam_selesai'],
                    'alasan' => $item['alasan'],
                    'status' => $item['status'],
                    'catatan_kepsek' => $item['catatan_kepsek'],
                ]
            );

            // Integrasi penuh: jika pengajuan lupa lapor berstatus 'disetujui', pastikan rekaman Presensi KBM juga terbuat
            if ($lupaLapor->status === 'disetujui') {
                Presensi::updateOrCreate(
                    [
                        'tutor_id' => $lupaLapor->tutor_id,
                        'murid_id' => $lupaLapor->murid_id,
                        'tgl_presensi' => $lupaLapor->tanggal,
                    ],
                    [
                        'lokasi_presensi_id' => $lokasiPusat?->id,
                        'kategori_tutorial_id' => $katKomunitas?->id,
                        'kode_pertemuan' => sprintf(
                            'KBM-%s-T%d-RETRO',
                            str_replace('-', '', $lupaLapor->tanggal),
                            $lupaLapor->tutor_id
                        ),
                        'moda_pembelajaran' => 'sekolah',
                        'durasi_pilihan' => 2.00,
                        'nominal_honor_snapshot' => (float) ($katKomunitas?->nominal_honor ?? 75000),
                        'is_flat_pertemuan_snapshot' => (bool) ($katKomunitas?->is_flat_pertemuan ?? false),
                        'jam_mulai' => $lupaLapor->jam_mulai,
                        'jam_selesai' => $lupaLapor->jam_selesai,
                        'foto_mulai' => 'dummy/presensi_lupa_lapor.jpg',
                        'foto_selesai' => 'dummy/presensi_lupa_lapor.jpg',
                        'lokasi_mulai' => '-6.930853, 107.607463',
                        'lokasi_selesai' => '-6.930853, 107.607463',
                        'lokasi_akurasi' => 15.00,
                        'is_mocked' => false,
                        'status' => 'hadir',
                        'shift_nama' => 'Realisasi Lupa Lapor',
                        'status_kehadiran' => 'tepat_waktu',
                        'menit_keterlambatan' => 0,
                    ]
                );
            }
        }
    }
}
