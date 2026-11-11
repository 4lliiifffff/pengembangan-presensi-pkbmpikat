<?php

namespace App\Services;

use App\Models\KategoriTutorial;
use App\Models\Murid;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Tutor;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PayrollService
{
    /**
     * Resolusi kategori tutorial dan nominal honor berdasarkan data sesi dan profil siswa.
     */
    public function resolveHonorSesi(
        string $moda,
        float $durasiJam,
        Murid|Siswa|null $siswa = null,
        bool $isGabungan = false,
        ?int $kategoriTutorialId = null
    ): array {
        $isAbk = (bool) ($siswa?->is_abk ?? false);
        $kategori = null;

        if ($kategoriTutorialId) {
            $kategori = KategoriTutorial::find($kategoriTutorialId);
        }

        if (! $kategori) {
            $jenisLayanan = ($moda === 'online') ? 'dl' : 'komunitas';
            $kategori = KategoriTutorial::resolveKategori($jenisLayanan, $durasiJam, $isAbk, $isGabungan);

            if (! $kategori) {
                // Fallback cari kategori terdekat atau default
                $kategori = KategoriTutorial::active()
                    ->where('jenis_layanan', $jenisLayanan)
                    ->where('is_abk', $isAbk)
                    ->orderBy('urutan')
                    ->first();
            }
        }

        $nominal = $kategori ? (float) $kategori->nominal_honor : ($isAbk ? 100000.0 : 75000.0);
        $isFlatPertemuan = (bool) ($kategori?->is_flat_pertemuan ?? false);

        return [
            'kategori_tutorial_id' => $kategori?->id,
            'kategori' => $kategori,
            'nominal_honor' => $nominal,
            'is_flat_pertemuan' => $isFlatPertemuan,
        ];
    }

    /**
     * Periksa apakah suatu presensi menggunakan skema tarif flat per pertemuan (tidak dikali jumlah murid).
     */
    public function isFlatPertemuanSesi(Presensi $presensi): bool
    {
        if ($presensi->is_flat_pertemuan_snapshot !== null) {
            return (bool) $presensi->is_flat_pertemuan_snapshot;
        }

        if ($presensi->kategori_tutorial_id && $presensi->kategoriTutorial) {
            return (bool) $presensi->kategoriTutorial->is_flat_pertemuan;
        }

        return false;
    }

    /**
     * Hitung honor untuk satu sesi presensi spesifik (dengan snapshot immutability).
     */
    public function hitungHonorSesi(Presensi $presensi, float $durasiJam = 1.0): float
    {
        // 1. Prioritas utama: snapshot nominal saat presensi dibuat
        if ($presensi->nominal_honor_snapshot !== null) {
            return (float) $presensi->nominal_honor_snapshot;
        }

        // 2. Prioritas kedua: relasi master kategori tutorial
        if ($presensi->kategori_tutorial_id && $presensi->kategoriTutorial) {
            return (float) $presensi->kategoriTutorial->nominal_honor;
        }

        // 3. Fallback: Standar SK sesuai status ABK siswa
        return ($presensi->siswa?->is_abk) ? 100000.0 : 75000.0;
    }

    /**
     * Kalkulasi honorarium bulanan untuk seorang tutor spesifik berbasis tarif sesi SK.
     */
    public function calculateTutorPayroll(Tutor $tutor, int $bulan, int $tahun, ?Collection $preloadedPresensis = null): array
    {
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2100, $tahun));
        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();

        // Gunakan presensi yang telah di-preload secara batch jika tersedia, atau query mandiri jika satuan
        if ($preloadedPresensis !== null) {
            $presensis = $preloadedPresensis;
        } else {
            $presensis = Presensi::with(['murid', 'siswa', 'kategoriTutorial'])
                ->where('tutor_id', $tutor->id)
                ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
                ->where('status', 'hadir')
                ->whereNotNull('jam_selesai')
                ->orderBy('tgl_presensi')
                ->orderBy('jam_mulai')
                ->orderBy('id')
                ->get();
        }

        // Kelompokkan presensi: jika kategori/sesi bertipe Flat Pertemuan, gabungkan murid dalam 1 pertemuan yang sama
        $groupedSessions = [];
        foreach ($presensis as $p) {
            $isFlat = $this->isFlatPertemuanSesi($p);
            if ($isFlat) {
                if (! empty($p->kode_pertemuan)) {
                    $groupKey = 'flat_kode_'.$p->kode_pertemuan;
                } else {
                    $jamMulaiKey = substr((string) $p->jam_mulai, 0, 5);
                    $fotoKey = $p->foto_mulai ?: 'nofoto';
                    $katKey = $p->kategori_tutorial_id ?: 0;
                    $groupKey = "flat_time_{$p->tgl_presensi}_{$jamMulaiKey}_{$katKey}_{$fotoKey}";
                }
            } else {
                $groupKey = 'single_'.$p->id;
            }

            $groupedSessions[$groupKey][] = $p;
        }

        $siswaSummary = [];
        $totalSesiHadir = 0;
        $totalJamMengajar = 0.0;
        $totalHonorarium = 0.0;
        $sessionRows = [];

        foreach ($groupedSessions as $groupKey => $groupItems) {
            /** @var Presensi $p */
            $p = $groupItems[0];
            $isFlatGroup = $this->isFlatPertemuanSesi($p);

            $mulai = Carbon::parse($p->jam_mulai);
            $selesai = Carbon::parse($p->jam_selesai);

            $durasiMenit = max(0, $mulai->diffInMinutes($selesai));
            $durasiJam = round($durasiMenit / 60, 2);
            if ($durasiJam <= 0) {
                $durasiJam = 1.0;
            }

            // Kumpulkan daftar murid yang hadir pada pertemuan ini
            $namaMuridList = [];
            $hasAbk = false;
            foreach ($groupItems as $item) {
                $m = $item->murid ?? $item->siswa;
                $nama = $m ? ($m->nama_murid ?? $m->nama_siswa) : 'Murid Umum';
                if (! in_array($nama, $namaMuridList, true)) {
                    $namaMuridList[] = $nama;
                }
                if ($m && $m->is_abk) {
                    $hasAbk = true;
                }
            }

            $jumlahMuridSesi = count($namaMuridList);
            if ($jumlahMuridSesi > 1) {
                $namaSiswa = implode(', ', $namaMuridList)." ({$jumlahMuridSesi} Murid)";
            } else {
                $namaSiswa = $namaMuridList[0] ?? 'Murid Umum';
            }

            $siswa = $p->murid ?? $p->siswa;
            $siswaId = $siswa ? $siswa->id : 0;
            $isAbk = $hasAbk;

            // Hitung honor sesi (untuk Flat Pertemuan: dihitung 1x per pertemuan tanpa dikali jumlah murid)
            $subtotalHonor = $this->hitungHonorSesi($p, $durasiJam);

            $totalSesiHadir += 1;
            $totalJamMengajar += $durasiJam;
            $totalHonorarium += $subtotalHonor;

            // Tentukan label kategori transparan untuk rincian slip honor
            $durasiSk = $p->kategoriTutorial ? (float) $p->kategoriTutorial->durasi_jam : null;
            $isDurasiSesuaiSk = $durasiSk !== null && abs($durasiSk - $durasiJam) < 0.1;
            $flatInfoLabel = $isFlatGroup ? ' • Flat Pertemuan' : '';

            if ($p->kategoriTutorial) {
                if ($isDurasiSesuaiSk) {
                    $kategoriNama = $p->kategoriTutorial->nama_kategori." ({$durasiSk} Jam{$flatInfoLabel})";
                } else {
                    $kategoriNama = $p->kategoriTutorial->nama_kategori." (Aktual {$durasiJam}j - Flat SK {$durasiSk}j{$flatInfoLabel})";
                }
            } else {
                $kategoriNama = "Tutorial Non-SK (Aktual {$durasiJam}j - Flat Default SK{$flatInfoLabel})";
            }

            // Opsi A: Untuk sesi Flat Pertemuan multi-murid, tampilkan 1 baris pertemuan berisi daftar murid yang hadir
            if ($isFlatGroup && $jumlahMuridSesi > 1) {
                $summaryKey = $groupKey;
                $siswaSummary[$summaryKey] = [
                    'murid_id' => 0,
                    'siswa_id' => 0,
                    'nama_murid' => $namaSiswa,
                    'nama_siswa' => $namaSiswa,
                    'tgl_presensi' => $p->tgl_presensi,
                    'kategori_nama' => $p->kategoriTutorial?->nama_kategori ?? 'Layanan Flat Pertemuan',
                    'is_flat_pertemuan' => true,
                    'jumlah_murid' => $jumlahMuridSesi,
                    'is_abk' => $isAbk,
                    'is_abk_label' => "Flat Pertemuan ({$jumlahMuridSesi} Murid)",
                    'total_sesi' => 1,
                    'total_jam' => $durasiJam,
                    'subtotal_honor' => $subtotalHonor,
                    'formatted_subtotal' => 'Rp '.number_format($subtotalHonor, 0, ',', '.'),
                ];
            } else {
                $summaryKey = $siswaId;
                if (! isset($siswaSummary[$summaryKey])) {
                    $siswaSummary[$summaryKey] = [
                        'murid_id' => $siswaId,
                        'siswa_id' => $siswaId,
                        'nama_murid' => $namaSiswa,
                        'nama_siswa' => $namaSiswa,
                        'is_flat_pertemuan' => $isFlatGroup,
                        'jumlah_murid' => 1,
                        'is_abk' => $isAbk,
                        'is_abk_label' => $isFlatGroup ? 'Flat Pertemuan' : ($isAbk ? 'ABK' : 'Reguler'),
                        'total_sesi' => 0,
                        'total_jam' => 0.0,
                        'subtotal_honor' => 0.0,
                        'formatted_subtotal' => 'Rp 0',
                    ];
                }

                $siswaSummary[$summaryKey]['total_sesi'] += 1;
                $siswaSummary[$summaryKey]['total_jam'] += $durasiJam;
                $siswaSummary[$summaryKey]['subtotal_honor'] += $subtotalHonor;
                $siswaSummary[$summaryKey]['formatted_subtotal'] = 'Rp '.number_format($siswaSummary[$summaryKey]['subtotal_honor'], 0, ',', '.');
            }

            $sessionRows[] = [
                'id' => $p->id,
                'tgl_presensi' => $p->tgl_presensi,
                'jam_mulai' => $p->jam_mulai,
                'jam_selesai' => $p->jam_selesai,
                'durasi_jam' => $durasiJam,
                'durasi_pilihan' => $p->durasi_pilihan ?? $durasiJam,
                'durasi_sk' => $durasiSk,
                'is_sesuai_sk' => $isDurasiSesuaiSk,
                'nama_murid' => $namaSiswa,
                'nama_siswa' => $namaSiswa,
                'jumlah_murid' => $jumlahMuridSesi,
                'is_flat_pertemuan' => $isFlatGroup,
                'is_abk' => $isAbk,
                'kategori_nama' => $kategoriNama,
                'subtotal' => $subtotalHonor,
                'formatted_subtotal' => 'Rp '.number_format($subtotalHonor, 0, ',', '.'),
                'moda_label' => $p->moda_label,
            ];
        }

        $totalIzinSakit = Presensi::where('tutor_id', $tutor->id)
            ->whereBetween('tgl_presensi', [$startDate, $endDate])
            ->whereIn('status', ['izin', 'sakit'])
            ->count();

        return [
            'tutor' => $tutor,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $startDate->translatedFormat('F Y'),
            'total_sesi_hadir' => $totalSesiHadir,
            'total_izin_sakit' => $totalIzinSakit,
            'total_jam' => round($totalJamMengajar, 2),
            'total_honor' => round($totalHonorarium, 2),
            'formatted_total_honor' => 'Rp '.number_format($totalHonorarium, 0, ',', '.'),
            'murid_summary' => array_values($siswaSummary),
            'siswa_summary' => array_values($siswaSummary),
            'session_rows' => $sessionRows,
        ];
    }

    /**
     * Format data sesi payroll tutor agar siap diekspor dan diimpor langsung oleh SIMPIKAT.
     */
    public function formatForSimpikat(Tutor $tutor, int $bulan, int $tahun): array
    {
        $payroll = $this->calculateTutorPayroll($tutor, $bulan, $tahun);
        $sesiList = [];

        foreach ($payroll['session_rows'] as $row) {
            $jenis = 'komunitas';
            if (isset($row['moda_label']) && strtolower((string) $row['moda_label']) === 'online') {
                $jenis = 'dl';
            }

            $durasiMenit = (int) round($row['durasi_jam'] * 60);

            $sesiList[] = [
                'tanggal' => $row['tgl_presensi'],
                'jenis' => $jenis,
                'durasi_menit' => $durasiMenit,
                'durasi_jam' => $row['durasi_jam'],
                'is_abk' => (bool) $row['is_abk'],
                'jumlah_rombel' => 1,
                'jumlah_murid' => $row['jumlah_murid'] ?? 1,
                'is_flat_pertemuan' => (bool) ($row['is_flat_pertemuan'] ?? false),
                'nominal_honor' => (float) $row['subtotal'],
                'kategori_nama' => $row['kategori_nama'],
                'keterangan' => $row['nama_murid'],
            ];
        }

        return [
            'sumber' => 'presensi-pikat-v2',
            'tutor' => [
                'id' => $tutor->id,
                'nik' => $tutor->nik,
                'nama' => $tutor->nama_lengkap,
                'email' => $tutor->email,
            ],
            'periode' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'label' => $payroll['periode_label'],
            ],
            'ringkasan' => [
                'total_sesi' => $payroll['total_sesi_hadir'],
                'total_jam' => $payroll['total_jam'],
                'total_honor' => $payroll['total_honor'],
                'formatted_total_honor' => $payroll['formatted_total_honor'],
            ],
            'data' => $sesiList,
        ];
    }

    /**
     * Rekapitulasi payroll global seluruh tutor per bulan.
     */
    public function generatePayrollSummary(int $bulan, int $tahun): array
    {
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2100, $tahun));
        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();

        $tutors = Tutor::orderBy('nama_lengkap')->get();

        // Batch preload seluruh presensi seluruh tutor dalam 1 query optimal
        $allPresensis = Presensi::with(['murid', 'siswa', 'kategoriTutorial'])
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status', 'hadir')
            ->whereNotNull('jam_selesai')
            ->orderBy('tgl_presensi')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get()
            ->groupBy('tutor_id');

        $payrollList = [];
        $totalAnggaranGlobal = 0.0;
        $totalJamGlobal = 0.0;
        $totalSesiGlobal = 0;

        foreach ($tutors as $tutor) {
            $tutorPresensis = $allPresensis->get($tutor->id, collect());
            $payroll = $this->calculateTutorPayroll($tutor, $bulan, $tahun, $tutorPresensis);
            $payrollList[] = $payroll;

            $totalAnggaranGlobal += $payroll['total_honor'];
            $totalJamGlobal += $payroll['total_jam'];
            $totalSesiGlobal += $payroll['total_sesi_hadir'];
        }

        $startDate = Carbon::createFromDate($tahun, $bulan, 1);

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $startDate->translatedFormat('F Y'),
            'total_tutor' => count($tutors),
            'total_sesi_global' => $totalSesiGlobal,
            'total_jam_global' => round($totalJamGlobal, 2),
            'total_anggaran_global' => round($totalAnggaranGlobal, 2),
            'formatted_total_anggaran' => 'Rp '.number_format($totalAnggaranGlobal, 0, ',', '.'),
            'payrolls' => $payrollList,
        ];
    }
}
