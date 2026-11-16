<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Services\AnalyticsService;
use App\Services\LaporanPresensiService;
use App\Services\PresensiService;
use App\Services\WebPushService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KepsekDashboardController extends Controller
{
    public function __construct(
        protected LaporanPresensiService $laporanService,
        protected PresensiService $presensiService,
        protected AnalyticsService $analyticsService,
        protected WebPushService $webPushService
    ) {
    }

    /* ─────────────────────────────────────────────
     |  DASHBOARD & ANALYTICS
     ───────────────────────────────────────────── */
    public function index()
    {
        $user = Auth::user();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Presensi personal kepala sekolah hari ini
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

        $counts = [
            'hadir' => $this->countHadir($today),
            'izin' => Presensi::whereDate('tgl_presensi', $today)->whereIn('status', ['izin', 'sakit'])->count(),
        ];

        $weekStart = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);
        $days = [];
        $max = 0;

        $weekRows = Presensi::whereBetween('tgl_presensi', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->whereNotNull('jam_selesai')
            ->get(['id', 'tgl_presensi', 'kode_pertemuan', 'is_flat_pertemuan_snapshot', 'foto_mulai'])
            ->groupBy(fn(Presensi $p) => $p->tgl_presensi instanceof Carbon ? $p->tgl_presensi->toDateString() : substr((string) $p->tgl_presensi, 0, 10));

        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i)->toDateString();
            $dayRows = $weekRows->get($date, collect());
            $count = $dayRows->groupBy(function (Presensi $p) {
                if ($p->is_flat_pertemuan_snapshot || !empty($p->kode_pertemuan)) {
                    return 'PRT:' . ($p->kode_pertemuan ?: ($p->foto_mulai ?: $p->id));
                }

                return 'ROW:' . $p->id;
            })->count();

            $days[] = [
                'label' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'][$i],
                'isoDay' => $date,
                'count' => $count,
            ];
            $max = max($max, $count);
        }

        $latest = Presensi::with(['murid', 'siswa', 'tutor'])
            ->orderByDesc('tgl_presensi')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->groupBy(function (Presensi $p) {
                if (!empty($p->kode_pertemuan)) {
                    return 'PRT:' . $p->kode_pertemuan;
                }
                if ($p->foto_mulai) {
                    return 'FOTO:' . $p->foto_mulai;
                }

                return 'ROW:' . $p->id;
            })
            ->map(function ($items) {
                /** @var Presensi $first */
                $first = $this->mapStatus($items->first());
                $names = $items->map(function ($item) {
                    $m = $item->murid ?? $item->siswa;

                    return $m?->nama_murid ?? ($m?->nama_siswa ?? ('Murid #' . ($item->murid_id ?? $item->siswa_id)));
                })->unique()->sort()->values();

                $first->siswa_display = $names->count() > 1
                    ? $names->implode(', ') . ' (' . $names->count() . ' Murid)'
                    : ($names->first() ?? 'Murid');

                return $first;
            })
            ->take(5)
            ->values();

        $monthlyTrend = $this->analyticsService->getMonthlyAttendanceTrend(6);
        $kpiRanking = $this->analyticsService->getTutorKpiRanking();

        return view('kepsek.dashboard', [
            'today' => $today,
            'todayPresensi' => $todayPresensi,
            'todayStatus' => $todayStatus,
            'counts' => $counts,
            'weekly' => ['days' => $days, 'max' => $max ?: 1],
            'latest' => $latest,
            'monthlyTrend' => $monthlyTrend,
            'kpiRanking' => $kpiRanking,
        ]);
    }

    /* ─────────────────────────────────────────────
     |  LAPORAN (rekap per tutor & hari operasional)
     ───────────────────────────────────────────── */
    public function laporan(Request $request)
    {
        $activeTab = $request->get('tab', 'harian');
        $bulan = (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month);
        $tahun = (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year);
        $tutorId = $request->get('tutor_id') ? (int) $request->get('tutor_id') : null;
        $siswaId = $request->get('murid_id', $request->get('siswa_id')) ? (int) $request->get('murid_id', $request->get('siswa_id')) : null;

        $harianFilters = [
            'tanggal_operasional' => $request->get('tanggal_operasional', Carbon::now('Asia/Jakarta')->toDateString()),
            'role_harian' => $request->get('role_harian'),
            'status_harian' => $request->get('status_harian'),
        ];
        $harianData = $this->laporanService->getLaporanHariOperasionalData($harianFilters);

        $rekapData = $this->laporanService->getRekapTutorBulanan($bulan, $tahun, $tutorId, $siswaId);

        $startDate = $rekapData['startDate'];
        $endDate = $rekapData['endDate'];
        $totalHadir = $rekapData['totalHadir'];
        $totalIzin = Presensi::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereIn('status', ['izin', 'sakit'])
            ->when($tutorId, fn($q) => $q->where('tutor_id', $tutorId))
            ->when($siswaId, fn($q) => $q->where('murid_id', $siswaId))
            ->count();
        $totalSesi = $rekapData['totalSesi'];
        $rekapTutor = $rekapData['rekapTutor'];
        $totalTutorAktif = $rekapData['totalTutorAktif'];

        $tahunOptions = range(Carbon::now('Asia/Jakarta')->year, Carbon::now('Asia/Jakarta')->year - 3);

        $allTutors = Tutor::orderBy('nama_lengkap')->get();
        $allSiswas = Siswa::orderBy('nama_murid')->get();
        $allMurids = $allSiswas;

        return view('kepsek.laporan', compact(
            'activeTab',
            'harianData',
            'rekapTutor',
            'totalHadir',
            'totalIzin',
            'totalSesi',
            'totalTutorAktif',
            'startDate',
            'endDate',
            'bulan',
            'tahun',
            'tahunOptions',
            'allTutors',
            'allSiswas',
            'allMurids',
            'tutorId',
            'siswaId'
        ));
    }

    /* ─────────────────────────────────────────────
     |  EXPORT PDF
     ───────────────────────────────────────────── */
    public function exportPdf(Request $request)
    {
        $tab = $request->get('tab', 'rekap');
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));
        $tutorId = $request->get('tutor_id') ? (int) $request->get('tutor_id') : null;
        $siswaId = $request->get('murid_id', $request->get('siswa_id')) ? (int) $request->get('murid_id', $request->get('siswa_id')) : null;

        $harianData = $this->laporanService->getLaporanHariOperasionalData([
            'tanggal_operasional' => $request->get('tanggal_operasional', Carbon::now('Asia/Jakarta')->toDateString()),
            'role_harian' => $request->get('role_harian'),
            'status_harian' => $request->get('status_harian'),
        ]);

        $rekapData = $this->laporanService->getRekapTutorBulanan($bulan, $tahun, $tutorId, $siswaId);

        $startDate = $rekapData['startDate'];
        $endDate = $rekapData['endDate'];
        $totalHadir = $rekapData['totalHadir'];
        $totalSesi = $rekapData['totalSesi'];
        $rekapTutor = $rekapData['rekapTutor'];
        $totalTutorAktif = $rekapData['totalTutorAktif'];

        // Waktu cetak eksplisit WIB (timezone app default sering UTC)
        $tanggalCetak = Carbon::now('Asia/Jakarta');

        $pdf = Pdf::loadView('kepsek.laporan_pdf', compact(
            'tab',
            'harianData',
            'rekapTutor',
            'totalHadir',
            'totalSesi',
            'totalTutorAktif',
            'startDate',
            'endDate',
            'tanggalCetak'
        ))->setPaper('a4', 'portrait');

        $filename = $tab === 'harian'
            ? 'Laporan_Presensi_Harian_PKBM_Pikat_' . str_replace('-', '', $harianData['tanggal']) . '.pdf'
            : 'Rekap_Kehadiran_Tutor_' . $startDate->format('Y_m') . '.pdf';

        return $pdf->download($filename);
    }

    /* ─────────────────────────────────────────────
     |  KELOLA LUPA LAPOR (Interactive Approval Workflow)
     ───────────────────────────────────────────── */
    public function lupaLapor(Request $request)
    {
        $query = PengajuanLupaLapor::with(['tutor.user', 'murid', 'siswa', 'user.magang'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        if ($request->filled('cari')) {
            $cari = $request->cari;
            $query->where(function ($q) use ($cari) {
                $q->whereHas('tutor', fn($t) => $t->where('nama_lengkap', 'like', "%{$cari}%"))
                    ->orWhereHas('murid', fn($m) => $m->where('nama_murid', 'like', "%{$cari}%"))
                    ->orWhereHas('siswa', fn($s) => $s->where('nama_murid', 'like', "%{$cari}%"))
                    ->orWhereHas('user', fn($u) => $u->where('nama_lengkap', 'like', "%{$cari}%")->orWhere('nik', 'like', "%{$cari}%"))
                    ->orWhere('alasan', 'like', "%{$cari}%");
            });
        }

        $total = (clone $query)->count();
        $totalPending = PengajuanLupaLapor::where('status', 'pending')->count();
        $items = $query->paginate(15)->withQueryString();

        return view('kepsek.lupa_lapor', compact('items', 'total', 'totalPending'));
    }

    public function setujuiLupaLapor(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($request, $id) {
            $item = PengajuanLupaLapor::where('id', $id)->lockForUpdate()->firstOrFail();
            if (!in_array($item->status, ['pending', 'menunggu'], true)) {
                return ['already_processed' => true, 'item' => $item, 'is_magang' => false];
            }

            if ($item->role === 'magang' || !$item->tutor_id) {
                $item->status = 'disetujui';
                $item->catatan_kepsek = $request->input('catatan_kepsek', 'Pengajuan disetujui oleh Kepala Sekolah');
                $item->verifikator_id = auth()->id();
                $item->save();

                $presensi = PresensiKaryawan::where('user_id', $item->user_id)
                    ->whereDate('tgl_presensi', $item->tanggal)
                    ->lockForUpdate()
                    ->first() ?? new PresensiKaryawan([
                        'user_id' => $item->user_id,
                        'tgl_presensi' => $item->tanggal,
                    ]);
                $presensi->jam_mulai = $presensi->jam_mulai ?: $item->jam_mulai;
                $presensi->jam_selesai = $item->jam_selesai;
                $presensi->status = 'hadir';
                $presensi->status_kehadiran = 'H';
                $presensi->foto_selesai = $presensi->foto_selesai ?: ($item->foto_bukti ?: ($presensi->foto_mulai ?: 'system_approved'));
                if (Schema::hasColumn($presensi->getTable(), 'pengajuan_lupa_lapor_id')) {
                    $presensi->pengajuan_lupa_lapor_id = $item->id;
                }
                $presensi->save();

                return ['already_processed' => false, 'item' => $item, 'is_magang' => true];
            }

            $item->status = 'disetujui';
            $item->catatan_kepsek = $request->input('catatan_kepsek', 'Pengajuan disetujui');
            $item->verifikator_id = auth()->id();
            $item->save();

            $this->presensiService->syncApprovedAttendance(
                tutorId: (int) $item->tutor_id,
                muridIds: (int) ($item->murid_id ?: $item->siswa_id),
                startDateStr: $item->tanggal,
                status: 'hadir',
                jamMulai: $item->jam_mulai,
                jamSelesai: $item->jam_selesai,
                materi: 'Pengajuan Lupa Lapor Disetujui: ' . $item->alasan,
                pengajuanLupaLaporId: $item->id
            );

            return ['already_processed' => false, 'item' => $item, 'is_magang' => false];
        });

        if ($result['already_processed']) {
            return back()->with('warning', 'Pengajuan Lupa Lapor ini sudah diverifikasi sebelumnya.');
        }

        /** @var PengajuanLupaLapor $item */
        $item = $result['item'];

        if ($result['is_magang']) {
            if ($item->user_id) {
                $this->webPushService->sendToUser($item->user_id, [
                    'title' => '✅ Pengajuan Lupa Lapor Magang Disetujui',
                    'body' => 'Pengajuan kehadiran retroaktif Anda untuk tanggal ' . $item->tanggal . ' telah disahkan oleh Kepala Sekolah.',
                    'url' => route('magang.lupa-lapor'),
                ]);
            }

            return back()->with('success', 'Pengajuan Lupa Lapor Magang disetujui & data presensi berhasil dicatat.');
        }

        // Kirim Web Push Notification ke Tutor
        $tutorUserId = $item->tutor?->user_id ?? $item->tutor_id;
        if ($tutorUserId) {
            $this->webPushService->sendToUser($tutorUserId, [
                'title' => '✅ Pengajuan Lupa Lapor Disetujui',
                'body' => 'Pengajuan Lupa Lapor Anda untuk tanggal ' . $item->tanggal . ' telah disetujui oleh Kepala Sekolah.',
                'url' => route('tutor.lupa-lapor'),
            ]);
        }

        return back()->with('success', 'Pengajuan Lupa Lapor disetujui & data presensi berhasil dicatat.');
    }

    public function tolakLupaLapor(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($request, $id) {
            $item = PengajuanLupaLapor::where('id', $id)->lockForUpdate()->firstOrFail();
            if (!in_array($item->status, ['pending', 'menunggu'], true)) {
                return ['already_processed' => true, 'item' => $item];
            }

            $item->status = 'ditolak';
            $item->catatan_kepsek = $request->input('catatan_kepsek', 'Pengajuan ditolak oleh Kepala Sekolah');
            $item->verifikator_id = auth()->id();
            $item->save();

            return ['already_processed' => false, 'item' => $item];
        });

        if ($result['already_processed']) {
            return back()->with('warning', 'Pengajuan Lupa Lapor ini sudah diverifikasi sebelumnya.');
        }

        /** @var PengajuanLupaLapor $item */
        $item = $result['item'];

        if ($item->role === 'magang' || !$item->tutor_id) {
            if ($item->user_id) {
                $this->webPushService->sendToUser($item->user_id, [
                    'title' => '❌ Pengajuan Lupa Lapor Magang Ditolak',
                    'body' => 'Pengajuan kehadiran Anda untuk tanggal ' . $item->tanggal . ' ditolak oleh Kepala Sekolah. Catatan: ' . $item->catatan_kepsek,
                    'url' => route('magang.lupa-lapor'),
                ]);
            }

            return back()->with('warning', 'Pengajuan Lupa Lapor Magang ditolak.');
        }

        // Kirim Web Push Notification ke Tutor
        $tutorUserId = $item->tutor?->user_id ?? $item->tutor_id;
        if ($tutorUserId) {
            $this->webPushService->sendToUser($tutorUserId, [
                'title' => '❌ Pengajuan Lupa Lapor Ditolak',
                'body' => 'Pengajuan Lupa Lapor Anda untuk tanggal ' . $item->tanggal . ' ditolak. Catatan: ' . $item->catatan_kepsek,
                'url' => route('tutor.lupa-lapor'),
            ]);
        }

        return back()->with('warning', 'Pengajuan Lupa Lapor ditolak.');
    }

    public function lupaLaporDestroy(int $id)
    {
        DB::transaction(function () use ($id) {
            $item = PengajuanLupaLapor::where('id', $id)->lockForUpdate()->firstOrFail();

            if (in_array($item->status, ['disetujui', 'approved'], true)) {
                $this->presensiService->revertApprovedPengajuanLupaLapor($item);
            }

            $item->delete();
        });

        return back()->with('success', 'Pengajuan berhasil dihapus.');
    }

    /* ─────────────────────────────────────────────
     |  KELOLA PENGAJUAN IZIN & SAKIT (TUTOR & MAGANG)
     ───────────────────────────────────────────── */
    public function pengajuanIzin(Request $request)
    {
        $query = PengajuanIzinSakit::with(['tutor', 'user.magang', 'verifikator'])
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->jenis);
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('cari')) {
            $cari = $request->cari;
            $query->where(function ($q) use ($cari) {
                $q->whereHas('tutor', fn($t) => $t->where('nama_lengkap', 'like', "%{$cari}%"))
                    ->orWhereHas('user', fn($u) => $u->where('nama_lengkap', 'like', "%{$cari}%"));
            });
        }

        $total = (clone $query)->count();
        $totalPending = PengajuanIzinSakit::where('status', 'pending')->count();
        $items = $query->paginate(15);

        return view('kepsek.pengajuan_izin', compact('items', 'total', 'totalPending'));
    }

    public function setujuiPengajuanIzin(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($request, $id) {
            $item = PengajuanIzinSakit::where('id', $id)->lockForUpdate()->firstOrFail();
            if (!in_array($item->status, ['pending', 'menunggu'], true)) {
                return ['already_processed' => true, 'item' => $item];
            }

            $item->status = 'disetujui';
            $item->disetujui_oleh = Auth::id();
            $item->catatan_verifikasi = $request->input('catatan_verifikasi', 'Pengajuan disetujui');
            $item->save();

            $this->presensiService->applyApprovedPengajuanIzin($item);

            return ['already_processed' => false, 'item' => $item];
        });

        if ($result['already_processed']) {
            return back()->with('warning', 'Pengajuan izin ini sudah diverifikasi sebelumnya.');
        }

        /** @var PengajuanIzinSakit $item */
        $item = $result['item'];

        if ($item->is_magang) {
            if ($item->user_id) {
                $this->webPushService->sendToUser($item->user_id, [
                    'title' => '✅ Pengajuan ' . ucfirst($item->jenis) . ' Disetujui',
                    'body' => 'Pengajuan ' . $item->jenis . ' Anda untuk tanggal ' . $item->tgl_mulai . ' telah disetujui oleh Kepala Sekolah.',
                    'url' => route('magang.pengajuan-izin'),
                ]);
            }

            return back()->with('success', 'Pengajuan ' . ucfirst($item->jenis) . ' magang disetujui & rekap kehadiran diperbarui.');
        }

        // Kirim Web Push Notification ke Tutor
        $tutorUserId = $item->tutor?->user_id ?? $item->tutor_id;
        if ($tutorUserId) {
            $this->webPushService->sendToUser($tutorUserId, [
                'title' => '✅ Pengajuan ' . ucfirst($item->jenis) . ' Disetujui',
                'body' => 'Pengajuan ' . $item->jenis . ' Anda untuk tanggal ' . $item->tgl_mulai . ' telah disetujui oleh Kepala Sekolah.',
                'url' => route('tutor.pengajuan-izin'),
            ]);
        }

        return back()->with('success', 'Pengajuan ' . ucfirst($item->jenis) . ' disetujui & data presensi disinkronkan.');
    }

    public function tolakPengajuanIzin(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($request, $id) {
            $item = PengajuanIzinSakit::where('id', $id)->lockForUpdate()->firstOrFail();
            if (!in_array($item->status, ['pending', 'menunggu'], true)) {
                return ['already_processed' => true, 'item' => $item];
            }

            $item->status = 'ditolak';
            $item->disetujui_oleh = Auth::id();
            $item->catatan_verifikasi = $request->input('catatan_verifikasi', 'Pengajuan ditolak');
            $item->save();

            return ['already_processed' => false, 'item' => $item];
        });

        if ($result['already_processed']) {
            return back()->with('warning', 'Pengajuan izin ini sudah diverifikasi sebelumnya.');
        }

        /** @var PengajuanIzinSakit $item */
        $item = $result['item'];

        if ($item->is_magang) {
            if ($item->user_id) {
                $this->webPushService->sendToUser($item->user_id, [
                    'title' => '❌ Pengajuan ' . ucfirst($item->jenis) . ' Ditolak',
                    'body' => 'Pengajuan ' . $item->jenis . ' Anda telah ditolak. Catatan: ' . $item->catatan_verifikasi,
                    'url' => route('magang.pengajuan-izin'),
                ]);
            }

            return back()->with('warning', 'Pengajuan ' . ucfirst($item->jenis) . ' magang ditolak.');
        }

        // Kirim Web Push Notification ke Tutor
        $tutorUserId = $item->tutor?->user_id ?? $item->tutor_id;
        if ($tutorUserId) {
            $this->webPushService->sendToUser($tutorUserId, [
                'title' => '❌ Pengajuan ' . ucfirst($item->jenis) . ' Ditolak',
                'body' => 'Pengajuan ' . $item->jenis . ' Anda telah ditolak. Catatan: ' . $item->catatan_verifikasi,
                'url' => route('tutor.pengajuan-izin'),
            ]);
        }

        return back()->with('warning', 'Pengajuan ' . ucfirst($item->jenis) . ' ditolak.');
    }

    public function destroyPengajuanIzin(int $id)
    {
        DB::transaction(function () use ($id) {
            $item = PengajuanIzinSakit::where('id', $id)->lockForUpdate()->firstOrFail();

            if (in_array($item->status, ['disetujui', 'approved'], true)) {
                $this->presensiService->revertApprovedPengajuanIzinByRole($item);
            }

            $item->delete();
        });

        return back()->with('success', 'Pengajuan berhasil dihapus.');
    }

    /* ─────────────────────────────────────────────
     |  PRESENSI LIST
     ───────────────────────────────────────────── */
    public function presensi(Request $request)
    {
        $startDateStr = $request->get('start_date', Carbon::now('Asia/Jakarta')->toDateString());
        $endDateStr = $request->get('end_date', Carbon::now('Asia/Jakarta')->toDateString());

        $startDate = Carbon::parse($startDateStr)->startOfDay();
        $endDate = Carbon::parse($endDateStr)->endOfDay();

        $tutorId = $request->get('tutor_id');
        $siswaId = $request->get('murid_id', $request->get('siswa_id'));
        $statusFilter = $request->get('status');

        $query = Presensi::with(['siswa', 'tutor'])
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($tutorId) {
            $query->where('tutor_id', $tutorId);
        }
        if ($siswaId) {
            $query->where('murid_id', $siswaId);
        }

        if ($statusFilter) {
            if ($statusFilter === 'hadir') {
                $query->where('status', 'hadir')->whereNotNull('foto_selesai');
            } elseif ($statusFilter === 'proses') {
                $query->whereNotNull('foto_mulai')->whereNull('foto_selesai');
            } elseif ($statusFilter === 'izin') {
                $query->whereIn('status', ['izin', 'sakit']);
            }
        }

        $presensi = $query->orderByDesc('tgl_presensi')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $tutors = Tutor::orderBy('nama_lengkap')->get();
        $siswas = Siswa::orderBy('nama_murid')->get();
        $murids = $siswas;

        $karyawanPresensi = PresensiKaryawan::with('user')
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderByDesc('tgl_presensi')
            ->orderByDesc('id')
            ->get();

        return view('kepsek.presensi', compact(
            'presensi',
            'karyawanPresensi',
            'startDateStr',
            'endDateStr',
            'tutors',
            'siswas',
            'murids',
            'tutorId',
            'siswaId',
            'statusFilter'
        ));
    }

    /* ─────────────────────────────────────────────
     |  HELPERS
     ───────────────────────────────────────────── */
    private function countHadir(string $date): int
    {
        $rows = Presensi::whereDate('tgl_presensi', $date)
            ->whereNotNull('jam_selesai')
            ->get(['id', 'kode_pertemuan', 'is_flat_pertemuan_snapshot', 'foto_mulai']);

        return $rows->groupBy(function (Presensi $p) {
            if ($p->is_flat_pertemuan_snapshot || !empty($p->kode_pertemuan)) {
                return 'PRT:' . ($p->kode_pertemuan ?: ($p->foto_mulai ?: $p->id));
            }

            return 'ROW:' . $p->id;
        })->count();
    }

    private function mapStatus(Presensi $p): Presensi
    {
        if ($p->status === 'alpha') {
            $p->status_label = 'ALPHA';
            $p->status_class = 'alpha';
        } elseif ($p->foto_mulai && $p->foto_selesai) {
            $p->status_label = 'SELESAI';
            $p->status_class = 'hadir';
        } elseif ($p->foto_mulai) {
            $p->status_label = 'SEDANG BERJALAN';
            $p->status_class = 'izin';
        } else {
            $p->status_label = 'BELUM ABSEN';
            $p->status_class = 'pending';
        }

        return $p;
    }
}
