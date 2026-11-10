<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tutor\Concerns\ResolvesTutor;
use App\Models\Jadwal;
use App\Models\JadwalSesi;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\Tutor;
use App\Services\PayrollService;
use App\Services\ShiftPresensiService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * TutorDashboardController - Controller Dashboard & Riwayat untuk Tutor
 *
 * Controller ini mengelola semua halaman yang dapat diakses oleh pengguna dengan role 'tutor':
 *  1. Dashboard utama tutor (rekap status presensi hari ini, jadwal mendatang)
 *  2. Halaman riwayat presensi tutor (dengan filter bulan dan status)
 *  3. Halaman jadwal kegiatan
 *
 * SIDANG FAQ:
 *   Q: Apa itu Trait 'ResolvesTutor' dan mengapa digunakan?
 *   A: ResolvesTutor adalah Trait yang mengandung method resolveTutor() untuk mendapatkan
 *      data tutor yang sedang login. Menggunakan Trait memungkinkan logika ini dibagi
 *      ke banyak controller (DRY - Don't Repeat Yourself) tanpa inheritance.
 *      Trait lebih fleksibel daripada inheritance karena PHP tidak mendukung multiple inheritance.
 *
 *   Q: Mengapa ada pengecekan sesi 'proses' dan 'selesai' di dashboard?
 *   A: Karena tutor bisa mengajar beberapa sesi dalam satu hari (multi-sesi).
 *      Dashboard menampilkan status paling relevan: jika ada sesi yang masih berjalan,
 *      itu yang diprioritaskan. Jika semua sudah selesai, tampilkan sesi terakhir yang selesai.
 */
class TutorDashboardController extends Controller
{
    // Trait untuk mendapatkan data tutor berdasarkan user yang sedang login
    use ResolvesTutor;

    /**
     * Membuat query presensi dasar untuk tutor tertentu.
     * Helper method untuk menghindari pengulangan kondisi where tutor_id.
     *
     * @param  Tutor  $tutor  Objek tutor yang akan di-query
     * @return Builder
     */
    protected function presensiQueryForTutor(Tutor $tutor)
    {
        return Presensi::where('tutor_id', $tutor->id);
    }

    /**
     * Menampilkan halaman dashboard utama tutor.
     *
     * Data yang dikirim ke view:
     *  - tutor          : Data profil tutor yang sedang login
     *  - recentPresensi : Semua presensi hari ini milik tutor (untuk tabel riwayat)
     *  - upcomingJadwal : Jadwal kegiatan yang akan datang (maks 8 item)
     *  - todayPresensi  : Satu presensi paling relevan hari ini (untuk kartu status)
     *  - todayStatus    : Status hari ini: 'belum_mulai', 'proses', atau 'selesai'
     *  - sisaDetikPulang: Sisa detik sebelum bisa absen pulang (untuk countdown timer)
     *
     * @return View
     */
    public function index(ShiftPresensiService $shiftService, PayrollService $payrollService)
    {
        $tutor = $this->resolveTutor();

        // Inisialisasi variabel default jika tutor belum terhubung
        $recentPresensi = collect(); // Koleksi kosong
        $upcomingJadwal = collect(); // Koleksi kosong
        $todaySessions = collect();  // Koleksi sesi KBM hari ini
        $payrollPreview = null;
        $todayPresensi = null;
        $todayStatus = 'belum_mulai'; // Status default: belum ada presensi hari ini
        $sisaDetikPulang = 0;            // 0 = tidak ada hitungan mundur
        $checkOutEligibility = null;

        if ($tutor) {
            $tz = 'Asia/Jakarta'; // Timezone WIB untuk konsistensi
            $today = Carbon::now($tz)->toDateString();
            $now = Carbon::now($tz);

            // Ambil semua sesi KBM hari ini milik tutor ini
            $rawTodaySessions = JadwalSesi::with(['murid.relKelas', 'siswa.relKelas', 'presensi', 'lokasiPresensi', 'jadwalRutin.lokasiPresensi', 'kategoriTutorial'])
                ->where('tutor_id', $tutor->id)
                ->whereDate('tanggal_rencana', $today)
                ->orderBy('jam_masuk_rencana')
                ->get();

            // Kelompokkan sesi KBM hari ini berdasarkan slot waktu & layanan (Multi-Murid dalam 1 Sesi Pertemuan)
            $todaySessions = $rawTodaySessions
                ->groupBy(function (JadwalSesi $s) {
                    $lokId = $s->lokasi_presensi_id ?? $s->jadwalRutin?->lokasi_presensi_id ?? '0';

                    return implode('|', [
                        substr((string) $s->jam_masuk_rencana, 0, 5),
                        substr((string) $s->jam_pulang_rencana, 0, 5),
                        (string) ($s->kategori_tutorial_id ?? '0'),
                        (string) $lokId,
                        (string) ($s->jenis_sesi ?? 'reguler'),
                    ]);
                })
                ->map(function ($items) {
                    /** @var JadwalSesi $first */
                    $first = $items->first();
                    $muridNames = $items->map(function ($s) {
                        $m = $s->murid ?? $s->siswa;

                        return $m->nama_murid ?? ($m->nama_siswa ?? ($m->nama_lengkap ?? 'Murid PKBM'));
                    })->unique()->values();

                    $kelasLabels = $items->map(function ($s) {
                        $m = $s->murid ?? $s->siswa;

                        return $m?->relKelas?->nama_kelas ?? ($m?->jenjang_paket_label ?? null);
                    })->filter()->unique()->values();

                    $allDone = $items->every(fn ($s) => $s->status === 'selesai' || ($s->presensi && $s->presensi->foto_selesai));
                    $anyInProgress = ! $allDone && $items->contains(fn ($s) => $s->status === 'berlangsung' || ($s->presensi && $s->presensi->foto_mulai && ! $s->presensi->foto_selesai));

                    return (object) [
                        'id' => $first->id,
                        'sesi_ids' => $items->pluck('id')->values()->all(),
                        'murid' => $first->murid,
                        'siswa' => $first->siswa,
                        'jumlah_murid' => $muridNames->count(),
                        'nama_murid_display' => $muridNames->count() > 1
                            ? $muridNames->implode(', ').' ('.$muridNames->count().' Murid)'
                            : ($muridNames->first() ?? 'Murid PKBM'),
                        'jenjang_label' => $kelasLabels->isNotEmpty() ? $kelasLabels->implode(' & ') : 'Bimbingan KBM',
                        'jam_masuk_rencana' => $first->jam_masuk_rencana,
                        'jam_pulang_rencana' => $first->jam_pulang_rencana,
                        'durasi_jam' => $first->durasi_jam,
                        'status' => $allDone ? 'selesai' : ($anyInProgress ? 'berlangsung' : $first->status),
                        'is_done' => $allDone,
                        'is_in_progress' => $anyInProgress,
                        'presensi' => $first->presensi,
                        'lokasiPresensi' => $first->lokasiPresensi ?? $first->jadwalRutin?->lokasiPresensi,
                        'kategoriTutorial' => $first->kategoriTutorial,
                        'is_flat_pertemuan' => (bool) ($first->kategoriTutorial?->is_flat_pertemuan ?? false),
                    ];
                })
                ->values();

            // Ambil estimasi payroll bulan berjalan
            try {
                $payrollPreview = $payrollService->calculateTutorPayroll($tutor, (int) $now->month, (int) $now->year);
            } catch (\Throwable) {
                $payrollPreview = null;
            }

            // Ambil semua presensi hari ini milik tutor (dikelompokkan per pertemuan untuk tampilan multi-murid/flat yang rapi)
            $rawRecentPresensi = $this->presensiQueryForTutor($tutor)
                ->with(['murid', 'siswa', 'kategoriTutorial'])
                ->whereDate('tgl_presensi', $today)
                ->orderByDesc('id')
                ->get();

            $recentPresensi = $rawRecentPresensi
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
                    /** @var Presensi $first */
                    $first = $items->first();
                    $names = $items->map(function ($item) {
                        $m = $item->murid ?? $item->siswa;

                        return $m?->nama_murid ?? ($m?->nama_siswa ?? 'Murid #'.($item->murid_id ?? $item->siswa_id));
                    })->unique()->sort()->values();

                    $first->siswa_label_group = $names->count() > 1
                        ? $names->implode(', ').' ('.$names->count().' Murid)'
                        : ($names->first() ?? 'Murid');
                    $first->jumlah_murid_group = $names->count();

                    return $first;
                })
                ->values();

            // Ambil jadwal mendatang (dari hari ini ke depan, maks 8 item)
            $upcomingJadwal = Jadwal::query()
                ->whereDate('tanggal', '>=', $today)
                ->orderBy('tanggal')
                ->limit(8)
                ->get();

            // ── Tentukan status presensi hari ini ──────────────────────────────
            // Strategi: ambil semua presensi hari ini, lalu tentukan mana yang
            // paling relevan untuk ditampilkan di kartu status dashboard

            $allTodayPresensi = Presensi::query()
                ->with(['siswa', 'jadwalSesi'])
                ->where('tutor_id', $tutor->id)
                ->whereDate('tgl_presensi', $today)
                ->orderByDesc('id')
                ->get();

            // Cari sesi yang MASIH BERJALAN (foto masuk ada, foto pulang belum ada)
            $activeSesi = $allTodayPresensi->first(fn ($p) => $p->foto_mulai && ! $p->foto_selesai);

            // Cari sesi yang sudah SELESAI (keduanya sudah ada)
            $doneSesi = $allTodayPresensi->first(fn ($p) => $p->foto_mulai && $p->foto_selesai);

            if ($activeSesi) {
                // Ada sesi yang masih berlangsung - tampilkan info sesi ini
                $todayPresensi = $activeSesi;
                $todayStatus = 'proses';

                // Hitung countdown menggunakan Model Hibrida Cerdas
                $checkOutEligibility = $shiftService->calculateCheckOutEligibility($activeSesi, $now);
                $sisaDetikPulang = (int) $checkOutEligibility['sisa_detik'];

            } elseif ($doneSesi) {
                // Tidak ada sesi berjalan, tapi ada yang sudah selesai
                $todayPresensi = $doneSesi;
                $todayStatus = 'selesai';
            }
            // Jika keduanya null → todayStatus tetap 'belum_mulai' (default)

            $approvedLupaDates = PengajuanLupaLapor::where('tutor_id', $tutor->id)
                ->where('status', 'disetujui')
                ->pluck('tanggal')
                ->toArray();

            // ── Cek sesi lampau yang belum presensi pulang & belum disetujui ──
            $unclosedPastSessionQuery = Presensi::with(['murid', 'siswa'])
                ->where('tutor_id', $tutor->id)
                ->whereDate('tgl_presensi', '<', $today)
                ->where(function ($q) {
                    $q->whereNotNull('foto_mulai')->orWhereNotNull('jam_mulai');
                })
                ->whereNull('jam_selesai')
                ->whereNull('foto_selesai')
                ->where(function ($q) {
                    $q->whereNull('status')->orWhereNotIn('status', ['izin', 'sakit', 'alpha']);
                })
                ->whereNotIn('tgl_presensi', $approvedLupaDates);

            $unclosedPastCount = (clone $unclosedPastSessionQuery)->count();
            $unclosedPastSession = $unclosedPastSessionQuery->orderByDesc('tgl_presensi')->orderByDesc('id')->first();

            $pendingLupaLaporCount = PengajuanLupaLapor::where('tutor_id', $tutor->id)
                ->where('status', 'pending')
                ->count();

            $unclosedSessionHasPending = false;
            if ($unclosedPastSession) {
                $unclosedSessionHasPending = PengajuanLupaLapor::where('tutor_id', $tutor->id)
                    ->whereDate('tanggal', Carbon::parse($unclosedPastSession->tgl_presensi)->toDateString())
                    ->where('status', 'pending')
                    ->exists();
            }
        }

        return view('tutor.dashboard', [
            'tutor' => $tutor,
            'recentPresensi' => $recentPresensi,
            'upcomingJadwal' => $upcomingJadwal,
            'todaySessions' => $todaySessions,
            'payrollPreview' => $payrollPreview,
            'todayPresensi' => $todayPresensi,
            'todayStatus' => $todayStatus,
            'sisaDetikPulang' => $sisaDetikPulang, // Digunakan oleh JavaScript countdown di view
            'checkOutEligibility' => $checkOutEligibility, // Info detail waktu buka kepulangan
            'unclosedPastSession' => $unclosedPastSession ?? null,
            'unclosedPastCount' => $unclosedPastCount ?? 0,
            'pendingLupaLaporCount' => $pendingLupaLaporCount ?? 0,
            'unclosedSessionHasPending' => $unclosedSessionHasPending ?? false,
        ]);
    }

    /**
     * Menampilkan halaman riwayat presensi tutor dengan filter bulan dan status.
     *
     * Fitur halaman ini:
     *  - Filter berdasarkan bulan (parameter GET 'tanggal' format YYYY-MM)
     *  - Filter berdasarkan status presensi (hadir/proses/izin)
     *  - Statistik ringkas bulan yang dipilih (hadir, izin, persentase)
     *  - Pagination 20 item per halaman
     *
     * SIDANG FAQ:
     *   Q: Apa itu Pagination di Laravel?
     *   A: Pagination adalah fitur untuk memecah data besar menjadi halaman-halaman kecil.
     *      Laravel otomatis membuat query LIMIT/OFFSET dan menyediakan link navigasi halaman.
     *      paginate(20) = tampilkan 20 item per halaman.
     *      withQueryString() = pertahankan parameter filter di URL saat pindah halaman.
     *
     *   Q: Bagaimana cara menghitung persentase kehadiran?
     *   A: Persentase = (jumlah hadir / total sesi) × 100.
     *      Total sesi = semua record presensi pada bulan tersebut (hadir + izin + proses).
     *      Jika total = 0, persentase juga = 0 (untuk menghindari division by zero).
     *
     * @param  Request  $request  Parameter filter: 'tanggal', 'status'
     * @return View|RedirectResponse
     */
    public function riwayat(Request $request)
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()
                ->route('tutor.dashboard')
                ->with('warning', 'Data tutor belum terhubung ke akun ini.');
        }

        // Ambil tanggal dari parameter GET, default: bulan ini
        // Format yang diharapkan: 'YYYY-MM-DD' atau 'YYYY-MM'
        $selectedDate = $request->get('tanggal', now()->toDateString());
        $date = Carbon::parse($selectedDate);

        // Ambil filter status (hadir/proses/izin), null jika tidak ada filter
        $statusFilter = request('status');

        // Query dasar: presensi milik tutor ini, pada bulan dan tahun yang dipilih
        $query = $this->presensiQueryForTutor($tutor)
            ->whereMonth('tgl_presensi', $date->month)
            ->whereYear('tgl_presensi', $date->year);

        // Terapkan filter status jika dipilih
        if ($statusFilter === 'hadir') {
            // Hadir = status hadir DAN sudah punya jam selesai (sesi selesai)
            $query->where('status', 'hadir')->whereNotNull('foto_selesai');
        } elseif ($statusFilter === 'proses') {
            // Proses = sudah masuk tapi belum pulang
            $query->whereNotNull('foto_mulai')->whereNull('foto_selesai');
        } elseif ($statusFilter === 'izin') {
            // Izin/Sakit = status izin atau sakit (ditetapkan oleh admin/kepsek)
            $query->whereIn('status', ['izin', 'sakit']);
        }

        // Ambil data dengan relasi siswa, diurutkan terbaru dulu, dengan pagination
        // withQueryString() memastikan parameter filter ikut terbawa saat ganti halaman
        $items = $query->with('siswa')
            ->orderByDesc('tgl_presensi')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // ── Hitung statistik untuk bulan yang dipilih (tanpa filter status) ──
        // Menggunakan clone agar query utama tidak terpengaruh
        $qBase = $this->presensiQueryForTutor($tutor)
            ->whereMonth('tgl_presensi', $date->month)
            ->whereYear('tgl_presensi', $date->year);

        $hadir = (clone $qBase)->where('status', 'hadir')->whereNotNull('foto_selesai')->count();
        $izin = (clone $qBase)->whereIn('status', ['izin', 'sakit'])->count();
        $total = (clone $qBase)->count();
        // Persentase kehadiran: hadir / total × 100, rounded ke integer
        $persentase = $total > 0 ? round(($hadir / $total) * 100) : 0;

        return view('tutor.riwayat', [
            'tutor' => $tutor,
            'items' => $items,         // Data presensi terfilter (paginasi)
            'hadir' => $hadir,         // Jumlah sesi hadir di bulan ini
            'izin' => $izin,          // Jumlah sesi izin di bulan ini
            'persentase' => $persentase,    // Persentase kehadiran (0-100)
            'selectedDate' => $selectedDate,  // Tanggal/bulan yang sedang dilihat
            'statusFilter' => $statusFilter,  // Filter status yang aktif
        ]);
    }

    /**
     * Tampilkan agenda PKBM (Telah dilebur ke Jadwal Sesi tab agenda).
     */
    public function jadwal(Request $request): RedirectResponse
    {
        return redirect()->route('tutor.jadwal', array_merge(
            ['tab' => 'agenda'],
            $request->only('tanggal')
        ));
    }
}
