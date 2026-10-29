<?php

namespace Database\Seeders;

use App\Models\JadwalKerja;
use App\Models\JadwalRutin;
use App\Models\JadwalSesi;
use App\Models\KategoriTutorial;
use App\Models\LokasiPresensi;
use App\Models\Murid;
use App\Models\Tutor;
use Illuminate\Database\Seeder;

class JadwalRutinDanSesiSeeder extends Seeder
{
    /**
     * Run the database seeds for Jadwal Rutin Mingguan & Realisasi Jadwal Sesi Harian.
     */
    public function run(): void
    {
        $lokasiPusat = LokasiPresensi::where('tipe', 'pusat')->first() ?? LokasiPresensi::first();
        $lokasiKomunitas = LokasiPresensi::where('tipe', 'komunitas')->first() ?? $lokasiPusat;

        $shiftPagi = JadwalKerja::where('kode_shift', 'pagi')->first();
        $shiftSiang = JadwalKerja::where('kode_shift', 'siang')->first();

        $katKomunitas = KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('durasi_jam', 2.00)
            ->where('is_abk', false)
            ->where('is_gabungan', false)
            ->first();

        $katKomunitasAbk = KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('is_abk', true)
            ->first();

        $katKomunitasPanjang = KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('durasi_jam', 3.00)
            ->first();

        $katGabungan = KategoriTutorial::where('is_gabungan', true)->first();

        $katDl = KategoriTutorial::where('jenis_layanan', 'dl')
            ->where('is_abk', false)
            ->first();

        $katDlAbk = KategoriTutorial::where('jenis_layanan', 'dl')
            ->where('is_abk', true)
            ->first();

        $tutorSendi = Tutor::where('nik', 'TTR001')->first();
        $tutorNailul = Tutor::where('nik', 'TTR002')->first();
        $tutorWina = Tutor::where('nik', 'TTR003')->first();
        $tutorInka = Tutor::where('nik', 'TTR004')->first();
        $tutorTary = Tutor::where('nik', 'TTR005')->first();
        $tutorMaura = Tutor::where('nik', 'TTR006')->first();
        $tutorNova = Tutor::where('nik', 'TTR007')->first();
        $tutorDani = Tutor::where('nik', 'TTR008')->first();

        $muridByAbsen = fn (int $noAbsen): ?Murid => Murid::where('no_absen', $noAbsen)->first();

        $polaRutinList = [
            // 1. Tutorial Komunitas ABK (Kak Sendi - Ari Tri Agusta)
            [
                'murid' => $muridByAbsen(1),
                'tutor' => $tutorSendi,
                'kategori' => $katKomunitasAbk,
                'shift' => $shiftPagi,
                'lokasi' => $lokasiPusat,
                'hari' => 'senin',
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '11:00:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Pendampingan Literasi & Numerasi Dasar ABK Paket A',
            ],
            // 2. Tutorial Komunitas Reguler (Kak Sendi - Audric Sebastian Tiago)
            [
                'murid' => $muridByAbsen(12),
                'tutor' => $tutorSendi,
                'kategori' => $katKomunitas,
                'shift' => $shiftPagi,
                'lokasi' => $lokasiPusat,
                'hari' => 'rabu',
                'jam_masuk' => '09:30:00',
                'jam_pulang' => '11:30:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Bimbingan Persiapan Ujian Kesetaraan Paket B Kelas 9',
            ],
            // 3. Tutorial Distance Learning (DL) ABK (Kak Tary - Raeesa Qamra Ramandita)
            [
                'murid' => $muridByAbsen(11),
                'tutor' => $tutorTary,
                'kategori' => $katDlAbk,
                'shift' => $shiftPagi,
                'lokasi' => $lokasiPusat,
                'hari' => 'selasa',
                'jam_masuk' => '10:00:00',
                'jam_pulang' => '11:30:00',
                'durasi_jam' => 1.50,
                'keterangan' => 'Tutorial Distance Learning Interaktif Khusus ABK Paket B',
            ],
            // 4. Tutorial Komunitas (Durasi Panjang 3 Jam) (Kak Wina - Arini Ulvy Khairunnisa)
            [
                'murid' => $muridByAbsen(16),
                'tutor' => $tutorWina,
                'kategori' => $katKomunitasPanjang,
                'shift' => $shiftPagi,
                'lokasi' => $lokasiPusat,
                'hari' => 'kamis',
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '12:00:00',
                'durasi_jam' => 3.00,
                'keterangan' => 'Pendalaman Materi Intensif Paket C Kelas 11 (3 Jam)',
            ],
            // 5. Tutorial Distance Learning (DL) Reguler (Kak Nailul - Muhammad Labibul Akmal)
            [
                'murid' => $muridByAbsen(14),
                'tutor' => $tutorNailul,
                'kategori' => $katDl,
                'shift' => $shiftSiang,
                'lokasi' => $lokasiPusat,
                'hari' => 'jumat',
                'jam_masuk' => '13:00:00',
                'jam_pulang' => '14:30:00',
                'durasi_jam' => 1.50,
                'keterangan' => 'Sesi Daring Sosiologi & Bahasa Inggris Paket C Kelas 10',
            ],
            // 6. Tutorial Komunitas Reguler (Kak Inka - M. Rafa Azka Putra)
            [
                'murid' => $muridByAbsen(4),
                'tutor' => $tutorInka,
                'kategori' => $katKomunitas,
                'shift' => $shiftPagi,
                'lokasi' => $lokasiPusat,
                'hari' => 'senin',
                'jam_masuk' => '10:00:00',
                'jam_pulang' => '12:00:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Tutorial Tatap Muka Paket A Kelas 3',
            ],
            // 7. Tutorial Komunitas Reguler (Kak Dani - Zahira Fatina Putri Erwina)
            [
                'murid' => $muridByAbsen(25),
                'tutor' => $tutorDani,
                'kategori' => $katKomunitas,
                'shift' => $shiftSiang,
                'lokasi' => $lokasiPusat,
                'hari' => 'rabu',
                'jam_masuk' => '13:00:00',
                'jam_pulang' => '15:00:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Bimbingan Akhir Kelulusan Paket C Kelas 12',
            ],
            // 8-10. Rombel Gabungan Komunitas Paket B Kelas 7 (Kak Nova - 3 Murid Rombel Flat Pertemuan)
            [
                'murid' => $muridByAbsen(26),
                'tutor' => $tutorNova,
                'kategori' => $katGabungan,
                'shift' => $shiftPagi,
                'lokasi' => $lokasiKomunitas,
                'hari' => 'selasa',
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '11:00:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Kelas Gabungan Rombel Paket B Kelas 7',
            ],
            [
                'murid' => $muridByAbsen(27),
                'tutor' => $tutorNova,
                'kategori' => $katGabungan,
                'shift' => $shiftPagi,
                'lokasi' => $lokasiKomunitas,
                'hari' => 'selasa',
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '11:00:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Kelas Gabungan Rombel Paket B Kelas 7',
            ],
            [
                'murid' => $muridByAbsen(28),
                'tutor' => $tutorNova,
                'kategori' => $katGabungan,
                'shift' => $shiftPagi,
                'lokasi' => $lokasiKomunitas,
                'hari' => 'selasa',
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '11:00:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Kelas Gabungan Rombel Paket B Kelas 7',
            ],
            // 11-12. Rombel Gabungan Komunitas Paket C Kelas 11 (Kak Maura - 2 Murid Rombel Flat Pertemuan)
            [
                'murid' => $muridByAbsen(64),
                'tutor' => $tutorMaura,
                'kategori' => $katGabungan,
                'shift' => $shiftSiang,
                'lokasi' => $lokasiKomunitas,
                'hari' => 'kamis',
                'jam_masuk' => '13:00:00',
                'jam_pulang' => '15:00:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Kelas Gabungan Rombel Paket C Kelas 11',
            ],
            [
                'murid' => $muridByAbsen(65),
                'tutor' => $tutorMaura,
                'kategori' => $katGabungan,
                'shift' => $shiftSiang,
                'lokasi' => $lokasiKomunitas,
                'hari' => 'kamis',
                'jam_masuk' => '13:00:00',
                'jam_pulang' => '15:00:00',
                'durasi_jam' => 2.00,
                'keterangan' => 'Kelas Gabungan Rombel Paket C Kelas 11',
            ],
        ];

        $tglLalu1 = now()->subDays(4)->toDateString();
        $tglLalu2 = now()->subDays(2)->toDateString();
        $tglHariIni = now()->toDateString();
        $tglBesok = now()->addDays(2)->toDateString();
        $hariIniNama = JadwalRutin::isoToHariName((int) now()->dayOfWeekIso);

        foreach ($polaRutinList as $index => $item) {
            if (! $item['murid'] || ! $item['tutor'] || ! $item['kategori']) {
                continue;
            }

            $rutin = JadwalRutin::updateOrCreate(
                [
                    'murid_id' => $item['murid']->id,
                    'tutor_id' => $item['tutor']->id,
                    'hari' => $item['hari'],
                    'jam_masuk' => $item['jam_masuk'],
                ],
                [
                    'kategori_tutorial_id' => $item['kategori']->id,
                    'jadwal_kerja_id' => $item['shift']?->id,
                    'lokasi_presensi_id' => $item['lokasi']?->id,
                    'jam_pulang' => $item['jam_pulang'],
                    'durasi_jam' => $item['durasi_jam'],
                    'is_active' => true,
                    'berlaku_mulai' => now()->startOfYear()->toDateString(),
                    'berlaku_sampai' => now()->endOfYear()->toDateString(),
                    'keterangan' => $item['keterangan'],
                ]
            );

            // Sesi 1: 4 Hari Lalu (Status: selesai - siap dihubungkan oleh PresensiKbmSeeder)
            JadwalSesi::updateOrCreate(
                [
                    'tutor_id' => $rutin->tutor_id,
                    'murid_id' => $rutin->murid_id,
                    'tanggal_rencana' => $tglLalu1,
                    'jam_masuk_rencana' => $rutin->jam_masuk,
                ],
                [
                    'jadwal_rutin_id' => $rutin->id,
                    'kategori_tutorial_id' => $rutin->kategori_tutorial_id,
                    'jadwal_kerja_id' => $rutin->jadwal_kerja_id,
                    'lokasi_presensi_id' => $rutin->lokasi_presensi_id,
                    'jam_pulang_rencana' => $rutin->jam_pulang,
                    'durasi_jam' => $rutin->durasi_jam,
                    'jenis_sesi' => 'rutin',
                    'status' => 'selesai',
                    'status_kehadiran_murid' => 'hadir',
                    'catatan' => $item['keterangan'].' (Pertemuan Pekan Lalu)',
                ]
            );

            // Sesi 2: 2 Hari Lalu (Sebagian selesai, sebagian contoh reschedule)
            if ($index === 5) {
                // Contoh sesi yang di-reschedule ke 2 hari mendatang
                JadwalSesi::updateOrCreate(
                    [
                        'tutor_id' => $rutin->tutor_id,
                        'murid_id' => $rutin->murid_id,
                        'tanggal_rencana' => $tglLalu2,
                        'jam_masuk_rencana' => $rutin->jam_masuk,
                    ],
                    [
                        'jadwal_rutin_id' => $rutin->id,
                        'kategori_tutorial_id' => $rutin->kategori_tutorial_id,
                        'jadwal_kerja_id' => $rutin->jadwal_kerja_id,
                        'lokasi_presensi_id' => $rutin->lokasi_presensi_id,
                        'jam_pulang_rencana' => $rutin->jam_pulang,
                        'durasi_jam' => $rutin->durasi_jam,
                        'jenis_sesi' => 'rutin',
                        'status' => 'reschedule',
                        'status_kehadiran_murid' => 'izin',
                        'alasan_penggantian' => 'Murid izin kontrol kesehatan keluarga, sesi dijadwalkan ulang.',
                        'catatan' => 'Dijadwalkan ulang ke '.$tglBesok,
                    ]
                );

                // Sesi Pengganti di 2 hari mendatang
                JadwalSesi::updateOrCreate(
                    [
                        'tutor_id' => $rutin->tutor_id,
                        'murid_id' => $rutin->murid_id,
                        'tanggal_rencana' => $tglBesok,
                        'jam_masuk_rencana' => '13:00:00',
                    ],
                    [
                        'jadwal_rutin_id' => $rutin->id,
                        'kategori_tutorial_id' => $rutin->kategori_tutorial_id,
                        'jadwal_kerja_id' => $shiftSiang?->id,
                        'lokasi_presensi_id' => $rutin->lokasi_presensi_id,
                        'jam_pulang_rencana' => '15:00:00',
                        'durasi_jam' => $rutin->durasi_jam,
                        'jenis_sesi' => 'pengganti',
                        'tanggal_asli' => $tglLalu2,
                        'alasan_penggantian' => 'Sesi pengganti dari tanggal '.$tglLalu2,
                        'status' => 'terjadwal',
                        'status_kehadiran_murid' => 'belum_presensi',
                        'catatan' => 'Sesi Pengganti Tutorial Tatap Muka Paket A Kelas 3',
                    ]
                );
            } else {
                JadwalSesi::updateOrCreate(
                    [
                        'tutor_id' => $rutin->tutor_id,
                        'murid_id' => $rutin->murid_id,
                        'tanggal_rencana' => $tglLalu2,
                        'jam_masuk_rencana' => $rutin->jam_masuk,
                    ],
                    [
                        'jadwal_rutin_id' => $rutin->id,
                        'kategori_tutorial_id' => $rutin->kategori_tutorial_id,
                        'jadwal_kerja_id' => $rutin->jadwal_kerja_id,
                        'lokasi_presensi_id' => $rutin->lokasi_presensi_id,
                        'jam_pulang_rencana' => $rutin->jam_pulang,
                        'durasi_jam' => $rutin->durasi_jam,
                        'jenis_sesi' => 'rutin',
                        'status' => 'selesai',
                        'status_kehadiran_murid' => 'hadir',
                        'catatan' => $item['keterangan'].' (Pertemuan Lanjutan)',
                    ]
                );
            }

            // Sesi 3: Hari Ini (Agar Dashboard Hari Ini memiliki sesi aktif & selesai)
            if ($index < 6) {
                $isSelesaiHariIni = $index < 3;
                JadwalSesi::updateOrCreate(
                    [
                        'tutor_id' => $rutin->tutor_id,
                        'murid_id' => $rutin->murid_id,
                        'tanggal_rencana' => $tglHariIni,
                        'jam_masuk_rencana' => $rutin->jam_masuk,
                    ],
                    [
                        'jadwal_rutin_id' => $rutin->id,
                        'kategori_tutorial_id' => $rutin->kategori_tutorial_id,
                        'jadwal_kerja_id' => $rutin->jadwal_kerja_id,
                        'lokasi_presensi_id' => $rutin->lokasi_presensi_id,
                        'jam_pulang_rencana' => $rutin->jam_pulang,
                        'durasi_jam' => $rutin->durasi_jam,
                        'jenis_sesi' => $rutin->hari === $hariIniNama ? 'rutin' : 'insidental',
                        'status' => $isSelesaiHariIni ? 'selesai' : 'terjadwal',
                        'status_kehadiran_murid' => $isSelesaiHariIni ? 'hadir' : 'belum_presensi',
                        'catatan' => $item['keterangan'].' (Sesi Hari Ini)',
                    ]
                );
            }
        }
    }
}
