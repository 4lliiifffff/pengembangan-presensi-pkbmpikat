<?php

namespace App\Services;

use App\Models\Presensi;
use App\Models\Tutor;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AnalyticsService
{
    /**
     * Dapatkan statistik tren kehadiran dan total jam mengajar bulanan selama N bulan terakhir.
     */
    public function getMonthlyAttendanceTrend(int $months = 6): array
    {
        $hasJamMulai = Schema::hasColumn((new Presensi)->getTable(), 'jam_mulai');
        $trend = [];

        $now = Carbon::now('Asia/Jakarta');

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $startOfMonth = $date->copy()->startOfMonth()->startOfDay();
            $endOfMonth = $date->copy()->endOfMonth()->endOfDay();

            $monthLabel = $date->translatedFormat('M Y');
            $shortLabel = $date->translatedFormat('M');

            $query = Presensi::whereBetween('tgl_presensi', [$startOfMonth->toDateString(), $endOfMonth->toDateString()]);

            $allRows = (clone $query)->get(['id', 'status', 'jam_mulai', 'jam_selesai', 'kode_pertemuan', 'is_flat_pertemuan_snapshot', 'foto_mulai']);
            $groupedMeetings = $allRows->groupBy(function (Presensi $p) {
                if ($p->is_flat_pertemuan_snapshot || ! empty($p->kode_pertemuan)) {
                    return 'PRT:'.($p->kode_pertemuan ?: ($p->foto_mulai ?: $p->id));
                }

                return 'ROW:'.$p->id;
            });

            $totalSesi = $groupedMeetings->count();
            $totalHadir = $groupedMeetings->filter(fn ($items) => $items->first()->jam_selesai !== null)->count();
            $totalIzinSakit = $groupedMeetings->filter(fn ($items) => in_array($items->first()->status, ['izin', 'sakit'], true))->count();

            $totalMenit = 0;
            if ($hasJamMulai) {
                foreach ($groupedMeetings as $items) {
                    $row = $items->first();
                    if (! $row->jam_mulai || ! $row->jam_selesai) {
                        continue;
                    }
                    try {
                        $m = Carbon::parse($row->jam_mulai);
                        $s = Carbon::parse($row->jam_selesai);
                        if ($s->gt($m)) {
                            $totalMenit += $m->diffInMinutes($s);
                        }
                    } catch (\Throwable) {
                    }
                }
            }

            $totalJam = round($totalMenit / 60, 1);
            $pctHadir = $totalSesi > 0 ? round(($totalHadir / $totalSesi) * 100) : 0;

            $trend[] = [
                'month' => $monthLabel,
                'short_month' => $shortLabel,
                'year' => $date->year,
                'month_num' => $date->month,
                'total_sesi' => $totalSesi,
                'total_hadir' => $totalHadir,
                'total_izin_sakit' => $totalIzinSakit,
                'total_jam_mengajar' => $totalJam,
                'pct_hadir' => $pctHadir,
            ];
        }

        return [
            'months' => array_column($trend, 'short_month'),
            'labels' => array_column($trend, 'month'),
            'total_sesi' => array_column($trend, 'total_sesi'),
            'total_hadir' => array_column($trend, 'total_hadir'),
            'total_izin_sakit' => array_column($trend, 'total_izin_sakit'),
            'total_jam' => array_column($trend, 'total_jam_mengajar'),
            'pct_hadir' => array_column($trend, 'pct_hadir'),
            'raw' => $trend,
        ];
    }

    /**
     * Dapatkan pemeringkatan Indikator Kinerja Utama (KPI) Tutor per periode bulan/tahun.
     */
    public function getTutorKpiRanking(?int $bulan = null, ?int $tahun = null): Collection
    {
        $targetBulan = $bulan ?? Carbon::now('Asia/Jakarta')->month;
        $targetTahun = $tahun ?? Carbon::now('Asia/Jakarta')->year;

        $startDate = Carbon::createFromDate($targetTahun, $targetBulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();

        $hasJamMulai = Schema::hasColumn((new Presensi)->getTable(), 'jam_mulai');
        $tutors = Tutor::orderBy('nama_lengkap')->get();

        // Pre-fetch seluruh presensi bulan ini dalam 1 query (mencegah N+1 query per tutor)
        $presensiByTutor = Presensi::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->get(['id', 'tutor_id', 'status', 'jam_mulai', 'jam_selesai', 'kode_pertemuan', 'is_flat_pertemuan_snapshot', 'foto_mulai'])
            ->groupBy('tutor_id');

        $ranked = $tutors->map(function (Tutor $tutor) use ($presensiByTutor, $hasJamMulai) {
            /** @var Collection<int, Presensi> $allTutorRows */
            $allTutorRows = $presensiByTutor->get($tutor->id, collect());
            $groupedTutorMeetings = $allTutorRows->groupBy(function (Presensi $p) {
                if ($p->is_flat_pertemuan_snapshot || ! empty($p->kode_pertemuan)) {
                    return 'PRT:'.($p->kode_pertemuan ?: ($p->foto_mulai ?: $p->id));
                }

                return 'ROW:'.$p->id;
            });

            $totalSesi = $groupedTutorMeetings->count();
            $totalHadir = $groupedTutorMeetings->filter(fn ($items) => $items->first()->jam_selesai !== null)->count();
            $totalIzinSakit = $groupedTutorMeetings->filter(fn ($items) => in_array($items->first()->status, ['izin', 'sakit'], true))->count();

            $totalMenit = 0;
            if ($hasJamMulai) {
                foreach ($groupedTutorMeetings as $items) {
                    $row = $items->first();
                    if (! $row->jam_mulai || ! $row->jam_selesai) {
                        continue;
                    }
                    try {
                        $m = Carbon::parse($row->jam_mulai);
                        $s = Carbon::parse($row->jam_selesai);
                        if ($s->gt($m)) {
                            $totalMenit += $m->diffInMinutes($s);
                        }
                    } catch (\Throwable) {
                    }
                }
            }

            $totalJam = round($totalMenit / 60, 1);
            $pctDisiplin = $totalSesi > 0 ? round(($totalHadir / $totalSesi) * 100) : 0;

            // Composite KPI score: 60% Kehadiran + 40% Volume Jam (Cap @ 40 Jam per bulan = 100%)
            $volumeScore = min(100, round(($totalJam / 40) * 100));
            $kpiScore = round(($pctDisiplin * 0.6) + ($volumeScore * 0.4), 1);

            $kategoriKinerja = match (true) {
                $kpiScore >= 85 => 'Sangat Baik',
                $kpiScore >= 70 => 'Baik',
                $kpiScore >= 50 => 'Cukup',
                default => 'Perlu Perhatian',
            };

            $badgeColor = match (true) {
                $kpiScore >= 85 => 'success',
                $kpiScore >= 70 => 'info',
                $kpiScore >= 50 => 'warning',
                default => 'danger',
            };

            return [
                'tutor' => $tutor,
                'total_sesi' => $totalSesi,
                'total_hadir' => $totalHadir,
                'total_izin_sakit' => $totalIzinSakit,
                'total_jam' => $totalJam,
                'pct_disiplin' => $pctDisiplin,
                'kpi_score' => $kpiScore,
                'kategori_kinerja' => $kategoriKinerja,
                'badge_color' => $badgeColor,
            ];
        });

        // Urutkan berdasarkan KPI score tertinggi
        $sorted = $ranked->sortByDesc('kpi_score')->values();

        // Tambahkan peringkat & rank badge
        return $sorted->map(function ($item, $index) {
            $rank = $index + 1;
            $rankBadge = match ($rank) {
                1 => '🥇 #1 Top Performer',
                2 => '🥈 #2 Runner Up',
                3 => '🥉 #3 Top 3',
                default => '#'.$rank,
            };

            $item['rank'] = $rank;
            $item['rank_badge'] = $rankBadge;

            return $item;
        });
    }
}
