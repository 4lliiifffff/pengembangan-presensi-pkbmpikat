<?php

namespace App\Services;

use App\Models\KategoriTutorial;
use App\Models\Murid;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PayrollService
{
    public function __construct(protected ?LemburService $lemburService = null)
    {
        $this->lemburService = $lemburService ?? app(LemburService::class);
    }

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
            $explicit = KategoriTutorial::find($kategoriTutorialId);
            if ($explicit) {
                $isStandardLayanan = in_array($explicit->jenis_layanan, ['komunitas', 'dl'], true) && ! $explicit->is_flat_pertemuan;
                if ($isStandardLayanan && ($isAbk !== (bool) $explicit->is_abk || $isGabungan !== (bool) $explicit->is_gabungan)) {
                    $kategori = KategoriTutorial::resolveKategori(
                        $explicit->jenis_layanan,
                        (float) ($explicit->durasi_jam ?: $durasiJam),
                        $isAbk,
                        $isGabungan
                    ) ?? $explicit;
                } else {
                    $kategori = $explicit;
                }
            }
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
     * Hitung jumlah hari izin/sakit unik tutor dalam rentang tanggal (per tanggal unik, bukan per baris murid).
     */
    public function countDistinctIzinSakitDays(int $tutorId, Carbon $startDate, Carbon $endDate): int
    {
        return (int) Presensi::where('tutor_id', $tutorId)
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereIn('status', ['izin', 'sakit'])
            ->selectRaw('COUNT(DISTINCT DATE(tgl_presensi)) as total_hari')
            ->value('total_hari');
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

        // Kelompokkan presensi:
        // 1. Jika Sesi Gabungan Komunitas (per rombel): kelompokkan per pertemuan (kode_pertemuan) lalu hitung berdasarkan jumlah rombel unik
        // 2. Jika kategori/sesi bertipe Flat Pertemuan: gabungkan seluruh murid dalam 1 pertemuan yang sama (1x tarif flat)
        // 3. Jika 1 Rombel Reguler/ABK: dihitung per baris murid & jenisnya (ABK 100k, Reguler 75k)
        $groupedSessions = [];
        foreach ($presensis as $p) {
            $isGabunganSesi = (bool) ($p->kategoriTutorial?->is_gabungan ?? false);
            $isFlat = $this->isFlatPertemuanSesi($p);

            if ($isGabunganSesi) {
                if (! empty($p->kode_pertemuan)) {
                    $groupKey = 'gabungan_kode_'.$p->kode_pertemuan;
                } else {
                    $jamMulaiKey = substr((string) $p->jam_mulai, 0, 5);
                    $fotoKey = $p->foto_mulai ?: 'nofoto';
                    $katKey = $p->kategori_tutorial_id ?: 0;
                    $groupKey = "gabungan_time_{$p->tgl_presensi}_{$jamMulaiKey}_{$katKey}_{$fotoKey}";
                }
            } elseif ($isFlat) {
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
            $isGabunganGroup = (bool) ($p->kategoriTutorial?->is_gabungan ?? false);
            $isFlatGroup = ! $isGabunganGroup && $this->isFlatPertemuanSesi($p);

            $mulai = Carbon::parse($p->jam_mulai);
            $selesai = Carbon::parse($p->jam_selesai);

            $durasiMenit = max(0, $mulai->diffInMinutes($selesai));
            $durasiJam = round($durasiMenit / 60, 2);
            if ($durasiJam <= 0) {
                $durasiJam = 1.0;
            }

            // Kumpulkan daftar murid & rombel (kelas_id) unik yang hadir pada pertemuan ini
            $namaMuridList = [];
            $uniqueKelasIds = [];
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
                $kId = (string) ($m?->kelas_id ?? 'rombel_'.($m?->id ?? $item->id));
                if (! in_array($kId, $uniqueKelasIds, true)) {
                    $uniqueKelasIds[] = $kId;
                }
            }

            $jumlahMuridSesi = count($namaMuridList);
            $jumlahRombelSesi = max(1, count($uniqueKelasIds));

            if ($isGabunganGroup) {
                $namaSiswa = implode(', ', $namaMuridList)." ({$jumlahRombelSesi} Rombel • {$jumlahMuridSesi} Murid)";
            } elseif ($jumlahMuridSesi > 1) {
                $namaSiswa = implode(', ', $namaMuridList)." ({$jumlahMuridSesi} Murid)";
            } else {
                $namaSiswa = $namaMuridList[0] ?? 'Murid Umum';
            }

            $siswa = $p->murid ?? $p->siswa;
            $siswaId = $siswa ? $siswa->id : 0;
            $isAbk = $hasAbk;

            // Hitung honor sesi:
            // - Sesi Gabungan Komunitas: tarif per rombel (misal 50.000) x jumlah rombel unik (misal 2 kelas = 100.000)
            // - Flat Pertemuan: 1x tarif flat per sesi tanpa dikali jumlah murid/rombel (misal 50.000)
            // - Reguler 1 Rombel: per murid & jenisnya (ABK 100.000, Reguler 75.000)
            $tarifSatuan = $this->hitungHonorSesi($p, $durasiJam);
            $subtotalHonor = $isGabunganGroup ? ($tarifSatuan * $jumlahRombelSesi) : $tarifSatuan;

            $totalSesiHadir += 1;
            $totalJamMengajar += $durasiJam;
            $totalHonorarium += $subtotalHonor;

            // Tentukan label kategori transparan untuk rincian slip honor
            $durasiSk = $p->kategoriTutorial ? (float) $p->kategoriTutorial->durasi_jam : null;
            $isDurasiSesuaiSk = $durasiSk !== null && abs($durasiSk - $durasiJam) < 0.1;
            if ($isGabunganGroup) {
                $flatInfoLabel = " • {$jumlahRombelSesi} Rombel";
            } elseif ($isFlatGroup) {
                $flatInfoLabel = ' • Flat Pertemuan';
            } else {
                $flatInfoLabel = '';
            }

            if ($p->kategoriTutorial) {
                if ($isDurasiSesuaiSk) {
                    $kategoriNama = $p->kategoriTutorial->nama_kategori." ({$durasiSk} Jam{$flatInfoLabel})";
                } else {
                    $kategoriNama = $p->kategoriTutorial->nama_kategori." (Aktual {$durasiJam}j - Flat SK {$durasiSk}j{$flatInfoLabel})";
                }
            } else {
                $kategoriNama = "Tutorial Non-SK (Aktual {$durasiJam}j - Flat Default SK{$flatInfoLabel})";
            }

            // Untuk sesi Gabungan Komunitas atau Flat Pertemuan multi-murid, tampilkan 1 baris pertemuan berisi daftar murid yang hadir
            if (($isGabunganGroup || $isFlatGroup) && $jumlahMuridSesi > 1) {
                $summaryKey = $groupKey;
                $siswaSummary[$summaryKey] = [
                    'murid_id' => 0,
                    'siswa_id' => 0,
                    'nama_murid' => $namaSiswa,
                    'nama_siswa' => $namaSiswa,
                    'tgl_presensi' => $p->tgl_presensi,
                    'kategori_nama' => $p->kategoriTutorial?->nama_kategori ?? ($isGabunganGroup ? 'Gabungan Komunitas (Per Rombel)' : 'Layanan Flat Pertemuan'),
                    'is_flat_pertemuan' => $isFlatGroup || $isGabunganGroup,
                    'is_gabungan' => $isGabunganGroup,
                    'jumlah_rombel' => $jumlahRombelSesi,
                    'jumlah_murid' => $jumlahMuridSesi,
                    'is_abk' => $isAbk,
                    'is_abk_label' => $isGabunganGroup
                        ? "Gabungan ({$jumlahRombelSesi} Rombel)"
                        : "Flat Pertemuan ({$jumlahMuridSesi} Murid)",
                    'total_sesi' => 1,
                    'total_jam' => $durasiJam,
                    'subtotal_honor' => $subtotalHonor,
                    'formatted_subtotal' => 'Rp. '.number_format($subtotalHonor, 0, ',', '.'),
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
                        'is_gabungan' => $isGabunganGroup,
                        'jumlah_rombel' => $jumlahRombelSesi,
                        'jumlah_murid' => 1,
                        'is_abk' => $isAbk,
                        'is_abk_label' => $isGabunganGroup ? "Gabungan ({$jumlahRombelSesi} Rombel)" : ($isFlatGroup ? 'Flat Pertemuan' : ($isAbk ? 'ABK' : 'Reguler')),
                        'total_sesi' => 0,
                        'total_jam' => 0.0,
                        'subtotal_honor' => 0.0,
                        'formatted_subtotal' => 'Rp. 0',
                    ];
                }

                $siswaSummary[$summaryKey]['total_sesi'] += 1;
                $siswaSummary[$summaryKey]['total_jam'] += $durasiJam;
                $siswaSummary[$summaryKey]['subtotal_honor'] += $subtotalHonor;
                $siswaSummary[$summaryKey]['formatted_subtotal'] = 'Rp. '.number_format($siswaSummary[$summaryKey]['subtotal_honor'], 0, ',', '.');
            }

            $sessionRows[] = [
                'id' => $p->id,
                'murid_id' => (($isGabunganGroup || $isFlatGroup) && $jumlahMuridSesi > 1) ? null : ($siswaId ?: null),
                'kode_pertemuan' => $p->kode_pertemuan,
                'tgl_presensi' => $p->tgl_presensi,
                'jam_mulai' => $p->jam_mulai,
                'jam_selesai' => $p->jam_selesai,
                'durasi_jam' => $durasiJam,
                'durasi_pilihan' => $p->durasi_pilihan ?? $durasiJam,
                'durasi_sk' => $durasiSk,
                'is_sesuai_sk' => $isDurasiSesuaiSk,
                'nama_murid' => $namaSiswa,
                'nama_siswa' => $namaSiswa,
                'jumlah_rombel' => $jumlahRombelSesi,
                'jumlah_murid' => $jumlahMuridSesi,
                'is_flat_pertemuan' => $isFlatGroup || $isGabunganGroup,
                'is_gabungan' => $isGabunganGroup,
                'is_abk' => $isAbk,
                'kategori_nama' => $kategoriNama,
                'subtotal' => $subtotalHonor,
                'formatted_subtotal' => 'Rp. '.number_format($subtotalHonor, 0, ',', '.'),
                'moda_label' => $p->moda_label,
            ];
        }

        // Hitung hari izin/sakit per tanggal unik (bukan count baris murid)
        $totalIzinSakit = $this->countDistinctIzinSakitDays($tutor->id, $startDate, $endDate);

        // Ambil honor lembur/rapat tutor yang telah disetujui jika tutor memiliki user_id
        $lemburItems = [];
        $totalHonorariumLembur = 0.0;
        if ($tutor->user_id) {
            $approvedLemburs = $this->lemburService->getApprovedLemburForUserInPeriod($tutor->user_id, $startDate, $endDate);
            foreach ($approvedLemburs as $lmb) {
                $nom = (float) $lmb->nominal_honor_sesi;
                $totalHonorariumLembur += $nom;
                $lemburItems[] = [
                    'id' => $lmb->id,
                    'tgl_presensi' => $lmb->tgl_presensi,
                    'jam_masuk' => $lmb->jam_masuk,
                    'jam_keluar' => $lmb->jam_keluar,
                    'judul_kegiatan' => $lmb->kegiatanLembur?->judul_kegiatan ?? ($lmb->catatan_kegiatan ?: 'Lembur / Rapat'),
                    'kategori_nama' => $lmb->kegiatanLembur?->kategoriLembur?->nama_kategori ?? 'Lembur / Rapat',
                    'nominal' => $nom,
                    'formatted_nominal' => 'Rp. '.number_format($nom, 0, ',', '.'),
                    'catatan' => $lmb->catatan_kegiatan,
                ];
            }
        }

        $totalHonorariumBersih = $totalHonorarium + $totalHonorariumLembur;

        return [
            'tutor' => $tutor,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $startDate->translatedFormat('F Y'),
            'total_sesi_hadir' => $totalSesiHadir,
            'total_izin_sakit' => $totalIzinSakit,
            'total_jam' => round($totalJamMengajar, 2),
            'total_honorarium_kbm' => round($totalHonorarium, 2),
            'subtotal_kbm' => round($totalHonorarium, 2),
            'formatted_subtotal_kbm' => 'Rp. '.number_format($totalHonorarium, 0, ',', '.'),
            'total_honorarium_lembur' => round($totalHonorariumLembur, 2),
            'subtotal_lembur' => round($totalHonorariumLembur, 2),
            'formatted_subtotal_lembur' => 'Rp. '.number_format($totalHonorariumLembur, 0, ',', '.'),
            'total_honorarium_bersih' => round($totalHonorariumBersih, 2),
            'formatted_total_honor_bersih' => 'Rp. '.number_format($totalHonorariumBersih, 0, ',', '.'),
            'total_honor' => round($totalHonorariumBersih, 2),
            'formatted_total_honor' => 'Rp. '.number_format($totalHonorariumBersih, 0, ',', '.'),
            'murid_summary' => array_values($siswaSummary),
            'siswa_summary' => array_values($siswaSummary),
            'session_rows' => $sessionRows,
            'lembur_items' => $lemburItems,
        ];
    }

    /**
     * Bangun data payroll tutor dari snapshot/items yang telah dikunci pada PayrollPeriod.
     */
    public function getTutorPayrollForPeriod(Tutor $tutor, int $bulan, int $tahun, ?PayrollPeriod $period = null): array
    {
        $period ??= $this->findPeriod($bulan, $tahun);

        if ($period && $period->isImmutable()) {
            return $this->buildTutorPayrollFromLockedPeriod($tutor, $bulan, $tahun, $period);
        }

        return $this->calculateTutorPayroll($tutor, $bulan, $tahun);
    }

    /**
     * Kalkulasi honorarium kehadiran harian dan lembur untuk staf/pimpinan (Admin & Kepala Sekolah).
     */
    public function calculatePegawaiPayroll(User $user, int $bulan, int $tahun): array
    {
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2100, $tahun));
        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();

        // 1. Ambil kehadiran sah dari presensi_karyawan (status = hadir & sudah clock-out)
        $kehadiranRows = PresensiKaryawan::where('user_id', $user->id)
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status', 'hadir')
            ->whereNotNull('jam_selesai')
            ->orderBy('tgl_presensi')
            ->get();

        $totalHariHadir = $kehadiranRows->count();
        $tarifHarian = $user->honor_harian !== null ? (float) $user->honor_harian : 25000.0;
        $subtotalKehadiran = $totalHariHadir * $tarifHarian;

        // 2. Ambil sesi lembur & rapat yang disetujui
        $approvedLemburs = $this->lemburService->getApprovedLemburForUserInPeriod($user->id, $startDate, $endDate);
        $lemburItems = [];
        $subtotalLembur = 0.0;
        foreach ($approvedLemburs as $lmb) {
            $nom = (float) $lmb->nominal_honor_sesi;
            $subtotalLembur += $nom;
            $lemburItems[] = [
                'id' => $lmb->id,
                'tgl_presensi' => $lmb->tgl_presensi,
                'jam_masuk' => $lmb->jam_masuk,
                'jam_keluar' => $lmb->jam_keluar,
                'judul_kegiatan' => $lmb->kegiatanLembur?->judul_kegiatan ?? ($lmb->catatan_kegiatan ?: 'Lembur / Rapat'),
                'kategori_nama' => $lmb->kegiatanLembur?->kategoriLembur?->nama_kategori ?? 'Lembur / Rapat',
                'nominal' => $nom,
                'formatted_nominal' => 'Rp. '.number_format($nom, 0, ',', '.'),
                'catatan' => $lmb->catatan_kegiatan,
            ];
        }

        $totalHonorBersih = $subtotalKehadiran + $subtotalLembur;

        return [
            'user' => $user,
            'role' => $user->role,
            'role_label' => $user->role === 'kepala_sekolah' ? 'Kepala Sekolah' : 'Administrator',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $startDate->translatedFormat('F Y'),
            'total_hari_hadir' => $totalHariHadir,
            'tarif_harian' => $tarifHarian,
            'honor_harian_rate' => $tarifHarian,
            'formatted_tarif_harian' => 'Rp. '.number_format($tarifHarian, 0, ',', '.'),
            'subtotal_kehadiran' => $subtotalKehadiran,
            'formatted_subtotal_kehadiran' => 'Rp. '.number_format($subtotalKehadiran, 0, ',', '.'),
            'total_sesi_lembur' => count($lemburItems),
            'subtotal_lembur' => $subtotalLembur,
            'formatted_subtotal_lembur' => 'Rp. '.number_format($subtotalLembur, 0, ',', '.'),
            'total_honor_bersih' => $totalHonorBersih,
            'formatted_total_honor_bersih' => 'Rp. '.number_format($totalHonorBersih, 0, ',', '.'),
            'total_honor' => $totalHonorBersih,
            'formatted_total_honor' => 'Rp. '.number_format($totalHonorBersih, 0, ',', '.'),
            'kehadiran_rows' => $kehadiranRows,
            'lembur_items' => $lemburItems,
        ];
    }

    /**
     * Dapatkan data payroll pegawai untuk periode tertentu (mendukung periode locked).
     */
    public function getPegawaiPayrollForPeriod(User $user, int $bulan, int $tahun, ?PayrollPeriod $period = null): array
    {
        $period ??= $this->findPeriod($bulan, $tahun);

        if ($period && $period->isImmutable()) {
            return $this->buildPegawaiPayrollFromLockedPeriod($user, $bulan, $tahun, $period);
        }

        return $this->calculatePegawaiPayroll($user, $bulan, $tahun);
    }

    /**
     * Rekonstruksi payroll pegawai dari payroll_items milik periode locked/published.
     */
    public function buildPegawaiPayrollFromLockedPeriod(User $user, int $bulan, int $tahun, PayrollPeriod $period): array
    {
        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $items = PayrollItem::where('period_id', $period->id)
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get();

        $itemHarian = $items->firstWhere('jenis_item', 'kehadiran_harian');
        $totalHariHadir = $itemHarian ? (int) $itemHarian->jumlah_sesi : 0;
        $tarifHarian = $itemHarian ? (float) $itemHarian->tarif : ($user->honor_harian !== null ? (float) $user->honor_harian : 25000.0);
        $subtotalKehadiran = $itemHarian ? (float) $itemHarian->nominal : 0.0;

        $lemburItems = [];
        $subtotalLembur = 0.0;
        foreach ($items->where('jenis_item', 'lembur_rapat') as $item) {
            $nom = (float) $item->nominal;
            $subtotalLembur += $nom;
            $lemburItems[] = [
                'id' => $item->presensi_lembur_id ?? $item->id,
                'tgl_presensi' => $item->tgl_presensi,
                'judul_kegiatan' => $item->keterangan ?: ($item->kategori ?? 'Lembur / Rapat'),
                'kategori_nama' => $item->kategori ?? 'Lembur / Rapat',
                'nominal' => $nom,
                'formatted_nominal' => 'Rp. '.number_format($nom, 0, ',', '.'),
                'catatan' => $item->keterangan,
            ];
        }

        $totalHonorBersih = $subtotalKehadiran + $subtotalLembur;

        return [
            'user' => $user,
            'role' => $user->role,
            'role_label' => $user->role === 'kepala_sekolah' ? 'Kepala Sekolah' : 'Administrator',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $startDate->translatedFormat('F Y'),
            'total_hari_hadir' => $totalHariHadir,
            'tarif_harian' => $tarifHarian,
            'honor_harian_rate' => $tarifHarian,
            'formatted_tarif_harian' => 'Rp. '.number_format($tarifHarian, 0, ',', '.'),
            'subtotal_kehadiran' => $subtotalKehadiran,
            'formatted_subtotal_kehadiran' => 'Rp. '.number_format($subtotalKehadiran, 0, ',', '.'),
            'total_sesi_lembur' => count($lemburItems),
            'subtotal_lembur' => $subtotalLembur,
            'formatted_subtotal_lembur' => 'Rp. '.number_format($subtotalLembur, 0, ',', '.'),
            'total_honor_bersih' => $totalHonorBersih,
            'formatted_total_honor_bersih' => 'Rp. '.number_format($totalHonorBersih, 0, ',', '.'),
            'total_honor' => $totalHonorBersih,
            'formatted_total_honor' => 'Rp. '.number_format($totalHonorBersih, 0, ',', '.'),
            'kehadiran_rows' => collect(),
            'lembur_items' => $lemburItems,
        ];
    }

    /**
     * Rekonstruksi payroll tutor dari payroll_items milik periode locked/published.
     */
    public function buildTutorPayrollFromLockedPeriod(Tutor $tutor, int $bulan, int $tahun, PayrollPeriod $period): array
    {
        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();

        $items = PayrollItem::where('period_id', $period->id)
            ->where('tutor_id', $tutor->id)
            ->orderBy('tgl_presensi')
            ->orderBy('id')
            ->get();

        $siswaSummary = [];
        $sessionRows = [];
        $lemburItems = [];
        $totalSesiHadir = 0;
        $totalJamMengajar = 0.0;
        $totalHonorarium = 0.0;
        $totalHonorariumLembur = 0.0;

        foreach ($items as $item) {
            $snap = is_array($item->snapshot) ? $item->snapshot : [];
            $tglPresensi = $item->tgl_presensi
                ? (is_string($item->tgl_presensi) ? $item->tgl_presensi : Carbon::parse($item->tgl_presensi)->toDateString())
                : null;

            // Pisahkan item lembur/rapat agar tidak tercampur ke sesi mengajar KBM
            if ($item->jenis_item === 'lembur_rapat') {
                $nom = (float) $item->nominal;
                $totalHonorariumLembur += $nom;
                $lemburItems[] = [
                    'id' => $item->presensi_lembur_id ?? $item->id,
                    'tgl_presensi' => $tglPresensi,
                    'jam_masuk' => $snap['jam_masuk'] ?? null,
                    'jam_keluar' => $snap['jam_keluar'] ?? null,
                    'judul_kegiatan' => (string) ($snap['judul_kegiatan'] ?? ($item->keterangan ?: 'Lembur / Rapat')),
                    'kategori_nama' => (string) ($snap['kategori_nama'] ?? ($item->kategori ?: 'Lembur / Rapat')),
                    'nominal' => $nom,
                    'formatted_nominal' => 'Rp. '.number_format($nom, 0, ',', '.'),
                    'catatan' => $snap['catatan'] ?? $item->keterangan,
                ];

                continue;
            }

            $durasiJam = (float) $item->total_jam;
            $subtotalHonor = (float) $item->nominal;
            $jumlahSesi = max(1, (int) $item->jumlah_sesi);
            $isFlatGroup = (bool) ($snap['is_flat_pertemuan'] ?? false);
            $isGabunganGroup = (bool) ($snap['is_gabungan'] ?? false);
            $jumlahRombel = max(1, (int) ($snap['jumlah_rombel'] ?? 1));
            $jumlahMurid = (int) ($snap['jumlah_murid'] ?? 1);
            $isAbk = (bool) ($snap['is_abk'] ?? false);
            $namaSiswa = (string) ($snap['nama_murid'] ?? ($item->murid?->nama_murid ?? 'Murid Umum'));
            $kategoriNama = (string) ($item->kategori ?? ($snap['kategori_nama'] ?? 'Tutorial KBM'));

            $totalSesiHadir += $jumlahSesi;
            $totalJamMengajar += $durasiJam;
            $totalHonorarium += $subtotalHonor;

            if ($isFlatGroup && $jumlahMurid > 1) {
                $summaryKey = 'item_'.$item->id;
                $siswaSummary[$summaryKey] = [
                    'murid_id' => 0,
                    'siswa_id' => 0,
                    'nama_murid' => $namaSiswa,
                    'nama_siswa' => $namaSiswa,
                    'tgl_presensi' => $tglPresensi,
                    'kategori_nama' => $kategoriNama,
                    'is_flat_pertemuan' => true,
                    'is_gabungan' => $isGabunganGroup,
                    'jumlah_rombel' => $jumlahRombel,
                    'jumlah_murid' => $jumlahMurid,
                    'is_abk' => $isAbk,
                    'is_abk_label' => $isGabunganGroup
                        ? "Gabungan ({$jumlahRombel} Rombel)"
                        : "Flat Pertemuan ({$jumlahMurid} Murid)",
                    'total_sesi' => $jumlahSesi,
                    'total_jam' => $durasiJam,
                    'subtotal_honor' => $subtotalHonor,
                    'formatted_subtotal' => 'Rp. '.number_format($subtotalHonor, 0, ',', '.'),
                ];
            } else {
                $siswaId = (int) ($item->murid_id ?? 0);
                $summaryKey = $siswaId ?: ('single_'.$item->id);
                if (! isset($siswaSummary[$summaryKey])) {
                    $siswaSummary[$summaryKey] = [
                        'murid_id' => $siswaId,
                        'siswa_id' => $siswaId,
                        'nama_murid' => $namaSiswa,
                        'nama_siswa' => $namaSiswa,
                        'is_flat_pertemuan' => $isFlatGroup,
                        'is_gabungan' => $isGabunganGroup,
                        'jumlah_rombel' => $jumlahRombel,
                        'jumlah_murid' => 1,
                        'is_abk' => $isAbk,
                        'is_abk_label' => $isGabunganGroup ? "Gabungan ({$jumlahRombel} Rombel)" : ($isFlatGroup ? 'Flat Pertemuan' : ($isAbk ? 'ABK' : 'Reguler')),
                        'total_sesi' => 0,
                        'total_jam' => 0.0,
                        'subtotal_honor' => 0.0,
                        'formatted_subtotal' => 'Rp. 0',
                    ];
                }

                $siswaSummary[$summaryKey]['total_sesi'] += $jumlahSesi;
                $siswaSummary[$summaryKey]['total_jam'] += $durasiJam;
                $siswaSummary[$summaryKey]['subtotal_honor'] += $subtotalHonor;
                $siswaSummary[$summaryKey]['formatted_subtotal'] = 'Rp. '.number_format($siswaSummary[$summaryKey]['subtotal_honor'], 0, ',', '.');
            }

            $sessionRows[] = [
                'id' => $snap['presensi_id'] ?? $item->id,
                'murid_id' => $item->murid_id,
                'kode_pertemuan' => $item->kode_pertemuan,
                'tgl_presensi' => $tglPresensi,
                'jam_mulai' => $snap['jam_mulai'] ?? '08:00:00',
                'jam_selesai' => $snap['jam_selesai'] ?? '10:00:00',
                'durasi_jam' => $durasiJam,
                'durasi_pilihan' => $snap['durasi_pilihan'] ?? $durasiJam,
                'durasi_sk' => $snap['durasi_sk'] ?? $durasiJam,
                'is_sesuai_sk' => (bool) ($snap['is_sesuai_sk'] ?? true),
                'nama_murid' => $namaSiswa,
                'nama_siswa' => $namaSiswa,
                'jumlah_rombel' => $jumlahRombel,
                'jumlah_murid' => $jumlahMurid,
                'is_flat_pertemuan' => $isFlatGroup,
                'is_gabungan' => $isGabunganGroup,
                'is_abk' => $isAbk,
                'kategori_nama' => $kategoriNama,
                'subtotal' => $subtotalHonor,
                'formatted_subtotal' => 'Rp. '.number_format($subtotalHonor, 0, ',', '.'),
                'moda_label' => $snap['moda_label'] ?? 'Sekolah (Tatap Muka)',
            ];
        }

        // Ambil total izin/sakit dari snapshot periode jika tersedia, atau hitung distinct tanggal
        $periodSnap = is_array($period->snapshot) ? $period->snapshot : [];
        $tutorIzinMap = $periodSnap['tutor_izin_sakit'] ?? [];
        $totalIzinSakit = array_key_exists((string) $tutor->id, $tutorIzinMap)
            ? (int) $tutorIzinMap[(string) $tutor->id]
            : $this->countDistinctIzinSakitDays($tutor->id, $startDate, $endDate);

        $totalHonorariumBersih = $totalHonorarium + $totalHonorariumLembur;

        return [
            'tutor' => $tutor,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $startDate->translatedFormat('F Y'),
            'total_sesi_hadir' => $totalSesiHadir,
            'total_izin_sakit' => $totalIzinSakit,
            'total_jam' => round($totalJamMengajar, 2),
            'total_honorarium_kbm' => round($totalHonorarium, 2),
            'subtotal_kbm' => round($totalHonorarium, 2),
            'formatted_subtotal_kbm' => 'Rp. '.number_format($totalHonorarium, 0, ',', '.'),
            'total_honorarium_lembur' => round($totalHonorariumLembur, 2),
            'subtotal_lembur' => round($totalHonorariumLembur, 2),
            'formatted_subtotal_lembur' => 'Rp. '.number_format($totalHonorariumLembur, 0, ',', '.'),
            'total_honorarium_bersih' => round($totalHonorariumBersih, 2),
            'formatted_total_honor_bersih' => 'Rp. '.number_format($totalHonorariumBersih, 0, ',', '.'),
            'total_honor' => round($totalHonorariumBersih, 2),
            'formatted_total_honor' => 'Rp. '.number_format($totalHonorariumBersih, 0, ',', '.'),
            'murid_summary' => array_values($siswaSummary),
            'siswa_summary' => array_values($siswaSummary),
            'session_rows' => $sessionRows,
            'lembur_items' => $lemburItems,
        ];
    }

    /**
     * Format data sesi payroll tutor agar siap diekspor dan diimpor langsung oleh SIMPIKAT.
     */
    public function formatForSimpikat(Tutor $tutor, int $bulan, int $tahun): array
    {
        $payroll = $this->getTutorPayrollForPeriod($tutor, $bulan, $tahun);
        $sesiList = [];
        $lemburList = [];

        foreach ($payroll['session_rows'] as $row) {
            $jenis = 'komunitas';
            if (isset($row['moda_label']) && str_contains(strtolower((string) $row['moda_label']), 'online')) {
                $jenis = 'dl';
            }

            $durasiMenit = (int) round($row['durasi_jam'] * 60);

            $sesiList[] = [
                'tanggal' => $row['tgl_presensi'],
                'jenis' => $jenis,
                'durasi_menit' => $durasiMenit,
                'durasi_jam' => $row['durasi_jam'],
                'is_abk' => (bool) $row['is_abk'],
                'jumlah_rombel' => (int) ($row['jumlah_rombel'] ?? 1),
                'jumlah_murid' => $row['jumlah_murid'] ?? 1,
                'is_flat_pertemuan' => (bool) ($row['is_flat_pertemuan'] ?? false),
                'nominal_honor' => (float) $row['subtotal'],
                'kategori_nama' => $row['kategori_nama'],
                'keterangan' => $row['nama_murid'],
            ];
        }

        // Sertakan sesi rapat & lembur yang disetujui ke dalam data ekspor SIMPIKAT
        foreach ($payroll['lembur_items'] ?? [] as $lmb) {
            $lemburRow = [
                'tanggal' => $lmb['tgl_presensi'],
                'jenis' => 'rapat',
                'durasi_menit' => 120,
                'durasi_jam' => 2.0,
                'is_abk' => false,
                'jumlah_rombel' => 1,
                'jumlah_murid' => 1,
                'is_flat_pertemuan' => true,
                'nominal_honor' => (float) $lmb['nominal'],
                'kategori_nama' => $lmb['kategori_nama'] ?: 'Rapat Koordinasi / Lembur',
                'keterangan' => $lmb['judul_kegiatan'] ?? 'Rapat Dinas / Lembur',
            ];
            $sesiList[] = $lemburRow;
            $lemburList[] = $lemburRow;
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
                'total_sesi' => count($sesiList),
                'total_sesi_kbm' => $payroll['total_sesi_hadir'],
                'total_sesi_lembur' => count($lemburList),
                'total_jam' => $payroll['total_jam'],
                'total_honor_kbm' => $payroll['total_honorarium_kbm'] ?? $payroll['total_honor'],
                'total_honor_lembur' => $payroll['total_honorarium_lembur'] ?? 0.0,
                'total_honor' => $payroll['total_honor'],
                'formatted_total_honor' => $payroll['formatted_total_honor'],
            ],
            'data' => $sesiList,
            'lembur_data' => $lemburList,
        ];
    }

    /**
     * Format rekapitulasi honor kehadiran & lembur seluruh pegawai (Admin & Kepala Sekolah) untuk pencatatan kas SIMPIKAT.
     */
    public function formatPegawaiForSimpikat(int $bulan, int $tahun): array
    {
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2100, $tahun));
        $periodLabel = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y');
        $period = $this->findPeriod($bulan, $tahun);

        $pegawaiUsers = User::whereIn('role', ['admin', 'kepala_sekolah'])
            ->orderBy('role')
            ->orderBy('nama_lengkap')
            ->get();

        $pegawaiList = [];
        $totalKehadiranHarian = 0;
        $totalSesiLembur = 0;
        $totalHonorKehadiran = 0.0;
        $totalHonorLembur = 0.0;
        $grandTotal = 0.0;

        foreach ($pegawaiUsers as $user) {
            $calc = $this->getPegawaiPayrollForPeriod($user, $bulan, $tahun, $period);
            // Lewati user nonaktif hanya jika tidak memiliki honor sama sekali pada periode ini
            if (! $user->is_active && $calc['total_honor_bersih'] <= 0) {
                continue;
            }
            $totalKehadiranHarian += $calc['total_hari_hadir'];
            $totalSesiLembur += $calc['total_sesi_lembur'];
            $totalHonorKehadiran += $calc['subtotal_kehadiran'];
            $totalHonorLembur += $calc['subtotal_lembur'];
            $grandTotal += $calc['total_honor_bersih'];

            $pegawaiList[] = [
                'user_id' => $user->id,
                'nama' => $user->nama_lengkap ?? $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->role === 'kepala_sekolah' ? 'Kepala Sekolah' : 'Administrator',
                'hari_hadir' => $calc['total_hari_hadir'],
                'tarif_harian' => $calc['tarif_harian'],
                'subtotal_kehadiran' => $calc['subtotal_kehadiran'],
                'sesi_lembur' => $calc['total_sesi_lembur'],
                'subtotal_lembur' => $calc['subtotal_lembur'],
                'total_honor' => $calc['total_honor_bersih'],
                'formatted_total_honor' => $calc['formatted_total_honor_bersih'],
            ];
        }

        return [
            'sumber' => 'presensi-pikat-v2',
            'jenis_pengeluaran' => 'honor_pegawai',
            'periode' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'label' => $periodLabel,
            ],
            'ringkasan' => [
                'total_pegawai' => count($pegawaiList),
                'total_hari_hadir' => $totalKehadiranHarian,
                'total_honor_kehadiran' => round($totalHonorKehadiran, 2),
                'total_sesi_lembur' => $totalSesiLembur,
                'total_honor_lembur' => round($totalHonorLembur, 2),
                'grand_total' => round($grandTotal, 2),
                'formatted_grand_total' => 'Rp. '.number_format($grandTotal, 0, ',', '.'),
            ],
            'data' => $pegawaiList,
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

        $period = $this->findPeriod($bulan, $tahun);
        $tutors = Tutor::orderBy('nama_lengkap')->get();

        $payrollList = [];
        $totalAnggaranGlobal = 0.0;
        $totalJamGlobal = 0.0;
        $totalSesiGlobal = 0;

        if ($period && $period->isImmutable()) {
            foreach ($tutors as $tutor) {
                $payroll = $this->buildTutorPayrollFromLockedPeriod($tutor, $bulan, $tahun, $period);
                $payrollList[] = $payroll;

                $totalAnggaranGlobal += $payroll['total_honor'];
                $totalJamGlobal += $payroll['total_jam'];
                $totalSesiGlobal += $payroll['total_sesi_hadir'];
            }
        } else {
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

            foreach ($tutors as $tutor) {
                $tutorPresensis = $allPresensis->get($tutor->id, collect());
                $payroll = $this->calculateTutorPayroll($tutor, $bulan, $tahun, $tutorPresensis);
                $payrollList[] = $payroll;

                $totalAnggaranGlobal += $payroll['total_honor'];
                $totalJamGlobal += $payroll['total_jam'];
                $totalSesiGlobal += $payroll['total_sesi_hadir'];
            }
        }

        $startDate = Carbon::createFromDate($tahun, $bulan, 1);

        $pegawaiUsers = User::whereIn('role', ['admin', 'kepala_sekolah'])->orderBy('nama_lengkap')->get();
        $pegawaiList = [];
        foreach ($pegawaiUsers as $pUser) {
            $pPayroll = $this->getPegawaiPayrollForPeriod($pUser, $bulan, $tahun, $period);
            $pegawaiList[] = $pPayroll;
            $totalAnggaranGlobal += $pPayroll['total_honor_bersih'];
        }

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_bulan' => PayrollPeriod::formatPeriodeBulan($bulan, $tahun),
            'periode_label' => $startDate->translatedFormat('F Y'),
            'period' => $period,
            'status_periode' => $period?->status ?? 'belum_dibuat',
            'total_tutor' => count($tutors),
            'total_pegawai' => count($pegawaiUsers),
            'total_sesi_global' => $totalSesiGlobal,
            'total_jam_global' => round($totalJamGlobal, 2),
            'total_anggaran_global' => round($totalAnggaranGlobal, 2),
            'formatted_total_anggaran' => 'Rp. '.number_format($totalAnggaranGlobal, 0, ',', '.'),
            'payrolls' => $payrollList,
            'pegawai_payrolls' => $pegawaiList,
        ];
    }

    /**
     * Cari PayrollPeriod berdasarkan bulan & tahun (aman jika tabel belum dimigrasi).
     */
    public function findPeriod(int $bulan, int $tahun): ?PayrollPeriod
    {
        if (! Schema::hasTable('payroll_periods')) {
            return null;
        }

        $periodeBulan = PayrollPeriod::formatPeriodeBulan($bulan, $tahun);

        return PayrollPeriod::where('periode_bulan', $periodeBulan)->first();
    }

    /**
     * Buat atau perbarui Draft Periode Payroll dan generate payroll_items dari sesi presensi selesai.
     */
    public function generateDraftPeriod(int $bulan, int $tahun, int $userId): PayrollPeriod
    {
        $periodeBulan = PayrollPeriod::formatPeriodeBulan($bulan, $tahun);

        return DB::transaction(function () use ($bulan, $tahun, $periodeBulan, $userId) {
            $period = PayrollPeriod::where('periode_bulan', $periodeBulan)->lockForUpdate()->first();

            if ($period && $period->isImmutable()) {
                throw new DomainException("Periode payroll {$periodeBulan} sudah dikunci ({$period->status}) dan tidak dapat di-generate ulang.");
            }

            if (! $period) {
                $period = PayrollPeriod::create([
                    'periode_bulan' => $periodeBulan,
                    'status' => PayrollPeriod::STATUS_DRAFT,
                    'dibuat_oleh' => $userId,
                ]);
            } else {
                $period->update([
                    'status' => PayrollPeriod::STATUS_DRAFT,
                    'dibuat_oleh' => $period->dibuat_oleh ?: $userId,
                    'diverifikasi_oleh' => null,
                    'diverifikasi_pada' => null,
                ]);
                PayrollItem::where('period_id', $period->id)->delete();
            }

            $tutors = Tutor::orderBy('id')->get();
            $totalAnggaran = 0.0;
            $totalJam = 0.0;
            $totalSesi = 0;
            $tutorIzinSakitMap = [];

            foreach ($tutors as $tutor) {
                $calc = $this->calculateTutorPayroll($tutor, $bulan, $tahun);
                $tutorIzinSakitMap[(string) $tutor->id] = $calc['total_izin_sakit'];

                foreach ($calc['session_rows'] as $row) {
                    PayrollItem::create([
                        'period_id' => $period->id,
                        'tutor_id' => $tutor->id,
                        'murid_id' => $row['murid_id'] ?: null,
                        'kode_pertemuan' => $row['kode_pertemuan'] ?? null,
                        'tgl_presensi' => $row['tgl_presensi'],
                        'kategori' => $row['kategori_nama'] ?? 'Tutorial KBM',
                        'jumlah_sesi' => 1,
                        'total_jam' => (float) $row['durasi_jam'],
                        'tarif' => (float) $row['subtotal'],
                        'nominal' => (float) $row['subtotal'],
                        'snapshot' => [
                            'presensi_id' => $row['id'],
                            'nama_murid' => $row['nama_murid'],
                            'jumlah_rombel' => $row['jumlah_rombel'] ?? 1,
                            'jumlah_murid' => $row['jumlah_murid'],
                            'is_flat_pertemuan' => $row['is_flat_pertemuan'],
                            'is_gabungan' => $row['is_gabungan'] ?? false,
                            'is_abk' => $row['is_abk'],
                            'jam_mulai' => $row['jam_mulai'],
                            'jam_selesai' => $row['jam_selesai'],
                            'durasi_pilihan' => $row['durasi_pilihan'],
                            'durasi_sk' => $row['durasi_sk'],
                            'is_sesuai_sk' => $row['is_sesuai_sk'],
                            'kategori_nama' => $row['kategori_nama'],
                            'moda_label' => $row['moda_label'],
                        ],
                    ]);
                }

                foreach ($calc['lembur_items'] as $lmb) {
                    PayrollItem::create([
                        'period_id' => $period->id,
                        'tutor_id' => $tutor->id,
                        'user_id' => $tutor->user_id,
                        'jenis_item' => 'lembur_rapat',
                        'presensi_lembur_id' => $lmb['id'],
                        'tgl_presensi' => $lmb['tgl_presensi'],
                        'kategori' => $lmb['kategori_nama'],
                        'jumlah_sesi' => 1,
                        'total_jam' => 2.0,
                        'tarif' => (float) $lmb['nominal'],
                        'nominal' => (float) $lmb['nominal'],
                        'keterangan' => $lmb['judul_kegiatan'],
                        'snapshot' => [
                            'tutor_id' => $tutor->id,
                            'jam_masuk' => $lmb['jam_masuk'] ?? null,
                            'jam_keluar' => $lmb['jam_keluar'] ?? null,
                            'judul_kegiatan' => $lmb['judul_kegiatan'],
                            'kategori_nama' => $lmb['kategori_nama'],
                            'catatan' => $lmb['catatan'] ?? null,
                        ],
                    ]);
                }

                $totalAnggaran += $calc['total_honor'];
                $totalJam += $calc['total_jam'];
                $totalSesi += $calc['total_sesi_hadir'];
            }

            // 2. Iterasi untuk Staf & Pimpinan (Admin & Kepala Sekolah)
            $pegawaiUsers = User::whereIn('role', ['admin', 'kepala_sekolah'])->orderBy('id')->get();
            foreach ($pegawaiUsers as $pUser) {
                $pCalc = $this->calculatePegawaiPayroll($pUser, $bulan, $tahun);
                if ($pCalc['total_hari_hadir'] > 0) {
                    PayrollItem::create([
                        'period_id' => $period->id,
                        'user_id' => $pUser->id,
                        'jenis_item' => 'kehadiran_harian',
                        'jumlah_sesi' => $pCalc['total_hari_hadir'],
                        'total_jam' => (float) ($pCalc['total_hari_hadir'] * 8),
                        'tarif' => (float) $pCalc['tarif_harian'],
                        'nominal' => (float) $pCalc['subtotal_kehadiran'],
                        'keterangan' => "Honor Kehadiran Harian ({$pCalc['total_hari_hadir']} Hari)",
                        'snapshot' => [
                            'nama_pegawai' => $pUser->nama_lengkap,
                            'role' => $pUser->role,
                            'total_hari_hadir' => $pCalc['total_hari_hadir'],
                            'tarif_harian' => $pCalc['tarif_harian'],
                        ],
                    ]);
                }

                foreach ($pCalc['lembur_items'] as $lmb) {
                    PayrollItem::create([
                        'period_id' => $period->id,
                        'user_id' => $pUser->id,
                        'jenis_item' => 'lembur_rapat',
                        'presensi_lembur_id' => $lmb['id'],
                        'tgl_presensi' => $lmb['tgl_presensi'],
                        'kategori' => $lmb['kategori_nama'],
                        'jumlah_sesi' => 1,
                        'total_jam' => 2.0,
                        'tarif' => (float) $lmb['nominal'],
                        'nominal' => (float) $lmb['nominal'],
                        'keterangan' => $lmb['judul_kegiatan'],
                        'snapshot' => [
                            'nama_pegawai' => $pUser->nama_lengkap,
                            'role' => $pUser->role,
                            'judul_kegiatan' => $lmb['judul_kegiatan'],
                            'catatan' => $lmb['catatan'] ?? null,
                        ],
                    ]);
                }

                $totalAnggaran += $pCalc['total_honor_bersih'];
            }

            $existingCorrections = $period->snapshot['corrections'] ?? [];

            $period->update([
                'snapshot' => [
                    'generated_at' => now()->toIso8601String(),
                    'total_tutor' => $tutors->count(),
                    'total_pegawai' => $pegawaiUsers->count(),
                    'total_sesi_global' => $totalSesi,
                    'total_jam_global' => round($totalJam, 2),
                    'total_anggaran_global' => round($totalAnggaran, 2),
                    'tutor_izin_sakit' => $tutorIzinSakitMap,
                    'corrections' => $existingCorrections,
                ],
            ]);

            return $period->fresh(['items']);
        });
    }

    /**
     * Admin memverifikasi periode payroll (draft/review -> terverifikasi).
     */
    public function verifyPeriod(PayrollPeriod $period, int $userId): PayrollPeriod
    {
        if ($period->isImmutable()) {
            throw new DomainException('Periode payroll yang sudah dikunci atau dipublikasikan tidak dapat diverifikasi ulang.');
        }

        if (! in_array($period->status, [PayrollPeriod::STATUS_DRAFT, PayrollPeriod::STATUS_REVIEW], true)) {
            throw new DomainException("Periode harus berstatus draft atau review untuk diverifikasi (status saat ini: {$period->status}).");
        }

        $period->update([
            'status' => PayrollPeriod::STATUS_TERVERIFIKASI,
            'diverifikasi_oleh' => $userId,
            'diverifikasi_pada' => now(),
        ]);

        return $period->fresh();
    }

    /**
     * Kepala Sekolah menyetujui & mengunci periode payroll (terverifikasi -> locked).
     */
    public function lockPeriod(PayrollPeriod $period, int $userId): PayrollPeriod
    {
        if ($period->status !== PayrollPeriod::STATUS_TERVERIFIKASI) {
            throw new DomainException('Periode payroll harus diverifikasi oleh Admin terlebih dahulu sebelum disetujui & dikunci oleh Kepala Sekolah.');
        }

        $period->update([
            'status' => PayrollPeriod::STATUS_LOCKED,
            'dikunci_oleh' => $userId,
            'dikunci_pada' => now(),
        ]);

        return $period->fresh();
    }

    /**
     * Admin mempublikasikan periode payroll yang sudah disetujui/dikunci Kepala Sekolah (locked -> published).
     */
    public function publishPeriod(PayrollPeriod $period, int $userId): PayrollPeriod
    {
        if ($period->status !== PayrollPeriod::STATUS_LOCKED) {
            throw new DomainException('Periode payroll harus berstatus terkunci (disetujui Kepala Sekolah) sebelum dapat dipublikasikan.');
        }

        $period->update([
            'status' => PayrollPeriod::STATUS_PUBLISHED,
            'dipublikasi_oleh' => $userId,
            'dipublikasi_pada' => now(),
        ]);

        return $period->fresh();
    }

    /**
     * Prosedur koreksi tercatat (audit log di snapshot JSON periode) setelah periode locked/published
     * tanpa mengubah baris payroll_items historis secara langsung.
     */
    public function recordCorrectionNote(
        PayrollPeriod $period,
        int $userId,
        int $tutorId,
        string $alasan,
        float $selisihNominal = 0.0
    ): PayrollPeriod {
        $snapshot = is_array($period->snapshot) ? $period->snapshot : [];
        $corrections = $snapshot['corrections'] ?? [];

        $corrections[] = [
            'dicatat_oleh' => $userId,
            'tutor_id' => $tutorId,
            'alasan' => $alasan,
            'selisih_nominal' => $selisihNominal,
            'dicatat_pada' => now()->toIso8601String(),
        ];

        $snapshot['corrections'] = $corrections;
        $period->update(['snapshot' => $snapshot]);

        return $period->fresh();
    }
}
