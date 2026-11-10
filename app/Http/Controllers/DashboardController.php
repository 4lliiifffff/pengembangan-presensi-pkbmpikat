<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\Concerns\ResolvesAdmin;
use App\Models\JadwalSesi;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use Carbon\Carbon;

class DashboardController extends Controller
{
    use ResolvesAdmin;

    public function index()
    {
        $this->resolveAdmin();
        $user = auth()->user();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Presensi personal admin hari ini
        $todayPresensi = PresensiKaryawan::where('user_id', $user->id)
            ->whereDate('tgl_presensi', $today)
            ->first();

        $todayStatus = 'belum';
        if ($todayPresensi) {
            if ($todayPresensi->foto_mulai && $todayPresensi->foto_selesai) {
                $todayStatus = 'selesai';
            } elseif ($todayPresensi->foto_mulai) {
                $todayStatus = 'proses';
            }
        }

        // Pengajuan Menunggu Tindakan (Pending Approval)
        $pendingIzin = PengajuanIzinSakit::where('status', 'pending')->count();
        $pendingLupaLapor = PengajuanLupaLapor::where('status', 'pending')->count();
        $pendingTotal = $pendingIzin + $pendingLupaLapor;

        // Snapshot KBM Hari Ini (kelompokkan jadwal sesi yang berada di slot waktu & tutor yang sama sebagai 1 sesi pertemuan)
        $todayJadwalRows = JadwalSesi::whereDate('tanggal_rencana', $today)->get([
            'id', 'tutor_id', 'jam_masuk_rencana', 'jam_pulang_rencana', 'kategori_tutorial_id', 'lokasi_presensi_id', 'jenis_sesi', 'status',
        ]);
        $groupedJadwalToday = $todayJadwalRows->groupBy(fn (JadwalSesi $s) => implode('|', [
            (string) $s->tutor_id,
            substr((string) $s->jam_masuk_rencana, 0, 5),
            substr((string) $s->jam_pulang_rencana, 0, 5),
            (string) ($s->kategori_tutorial_id ?? '0'),
            (string) ($s->lokasi_presensi_id ?? '0'),
            (string) ($s->jenis_sesi ?? 'reguler'),
        ]));
        $totalSesiHariIni = $groupedJadwalToday->count();
        $sesiSelesaiHariIni = $groupedJadwalToday->filter(fn ($items) => $items->every(fn ($s) => $s->status === 'selesai'))->count();

        // Hitung berdasarkan jam_selesai
        $counts = [
            'total_sesi' => $totalSesiHariIni,
            'hadir' => $this->countHadir($today),
            'izin' => Presensi::whereIn('status', ['izin', 'sakit'])
                ->whereDate('tgl_presensi', $today)
                ->count(),
            'pending_total' => $pendingTotal,
            'pending_izin' => $pendingIzin,
            'pending_lupa_lapor' => $pendingLupaLapor,
        ];

        // Statistik mingguan (ambil total pertemuan hadir per hari; sesi multi-murid/flat dihitung berdasarkan pertemuan unik).
        $weekStart = Carbon::now('Asia/Jakarta')->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $weeklyRows = Presensi::whereBetween('tgl_presensi', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->whereNotNull('jam_selesai')
            ->get(['id', 'tgl_presensi', 'kode_pertemuan', 'is_flat_pertemuan_snapshot', 'foto_mulai']);

        $weeklyCounts = $weeklyRows
            ->groupBy(fn (Presensi $p) => Carbon::parse($p->tgl_presensi)->toDateString())
            ->map(function ($dayItems) {
                return $dayItems->groupBy(function (Presensi $p) {
                    if ($p->is_flat_pertemuan_snapshot || ! empty($p->kode_pertemuan)) {
                        return 'PRT:'.($p->kode_pertemuan ?: ($p->foto_mulai ?: $p->id));
                    }

                    return 'ROW:'.$p->id;
                })->count();
            });

        $days = [];
        $max = 0;
        $dayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i)->toDateString();
            $count = (int) ($weeklyCounts[$date] ?? 0);

            $days[] = [
                'label' => $dayLabels[$i],
                'isoDay' => $date,
                'count' => $count,
            ];
            $max = max($max, $count);
        }

        // Data Baru (Kelompokkan sesi bersama agar tidak menduplikasi baris yang sama di Aktivitas Terbaru)
        $latestRaw = Presensi::with(['murid', 'siswa', 'tutor', 'kategoriTutorial'])
            ->orderByDesc('tgl_presensi')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $latest = $latestRaw
            ->groupBy(function (Presensi $p) {
                if (! empty($p->kode_pertemuan)) {
                    return 'PRT:'.$p->kode_pertemuan;
                }
                if ($p->foto_mulai) {
                    return 'FOTO:'.$p->foto_mulai;
                }

                return 'ROW:'.$p->id;
            })
            ->map(function ($items) {
                /** @var Presensi $p */
                $p = $items->first();
                $names = $items->map(function ($item) {
                    $m = $item->murid ?? $item->siswa;

                    return $m?->nama_murid ?? ($m?->nama_siswa ?? ('Murid #'.($item->murid_id ?? $item->siswa_id)));
                })->unique()->sort()->values();

                $p->siswa_display = $names->count() > 1
                    ? $names->implode(', ').' ('.$names->count().' Murid)'
                    : ($names->first() ?? 'Murid');

                if ($p->status === 'alpha') {
                    $p->status_label = 'ALPHA';
                    $p->status_class = 'alpha';
                } elseif ($p->foto_mulai && $p->foto_selesai) {
                    $p->status_label = 'SELESAI';
                    $p->status_class = 'hadir';
                } elseif ($p->foto_mulai) {
                    $p->status_label = 'SEDANG BERJALAN';
                    $p->status_class = 'pending';
                } elseif (in_array($p->status, ['izin', 'sakit'], true)) {
                    $p->status_label = strtoupper($p->status);
                    $p->status_class = 'izin';
                } else {
                    $p->status_label = 'BELUM ABSEN';
                    $p->status_class = 'pending';
                }

                return $p;
            })
            ->take(5)
            ->values();

        return view('admin.dashboard', [
            'today' => $today,
            'todayPresensi' => $todayPresensi,
            'todayStatus' => $todayStatus,
            'counts' => $counts,
            'weekly' => [
                'days' => $days,
                'max' => $max ?: 1,
            ],
            'latest' => $latest,
        ]);
    }

    // Hitung "hadir" berdasarkan pertemuan selesai (sesi multi-murid/flat dengan kode_pertemuan yang sama dihitung 1 sesi pertemuan).
    private function countHadir(string $date): int
    {
        $rows = Presensi::whereDate('tgl_presensi', $date)
            ->whereNotNull('jam_selesai')
            ->get(['id', 'kode_pertemuan', 'is_flat_pertemuan_snapshot', 'foto_mulai']);

        return $rows->groupBy(function (Presensi $p) {
            if ($p->is_flat_pertemuan_snapshot || ! empty($p->kode_pertemuan)) {
                return 'PRT:'.($p->kode_pertemuan ?: ($p->foto_mulai ?: $p->id));
            }

            return 'ROW:'.$p->id;
        })->count();
    }
}
