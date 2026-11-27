<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PresensiLembur;
use App\Models\User;
use App\Services\LemburService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LemburController extends Controller
{
    public function __construct(protected LemburService $lemburService) {}

    /**
     * Dashboard Manajemen Lembur & Agenda Rapat.
     */
    public function index(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();

        // 1. Agenda Kegiatan & Rapat Terjadwal
        $kegiatanQuery = KegiatanLembur::with(['kategoriLembur', 'penyelenggara', 'presensiLemburs.user'])
            ->whereBetween('tgl_kegiatan', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($request->filled('kategori_id')) {
            $kegiatanQuery->where('kategori_lembur_id', $request->get('kategori_id'));
        }

        if ($request->filled('cari')) {
            $cari = trim($request->get('cari'));
            $kegiatanQuery->where(function ($q) use ($cari) {
                $q->where('judul_kegiatan', 'like', "%{$cari}%")
                    ->orWhere('deskripsi', 'like', "%{$cari}%");
            });
        }

        $totalKegiatan = (clone $kegiatanQuery)->count();

        $kegiatans = $kegiatanQuery
            ->orderByDesc('tgl_kegiatan')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // 2. Daftar Pengajuan Lembur / Rapat yang Menunggu Verifikasi
        $pendingLemburs = PresensiLembur::with(['user', 'kegiatanLembur.kategoriLembur'])
            ->where('status_verifikasi', 'menunggu')
            ->orderByDesc('tgl_presensi')
            ->get();

        // 3. Master Kategori
        $kategoriList = KategoriLembur::orderBy('nama_kategori')->get();

        // 4. Daftar Pegawai & Tutor untuk Undangan Rapat
        $pesertaOptions = User::whereIn('role', ['admin', 'kepala_sekolah', 'tutor'])
            ->where('is_active', 1)
            ->orderBy('role')
            ->orderBy('nama_lengkap')
            ->get();

        $tahunOptions = range(Carbon::now('Asia/Jakarta')->year, Carbon::now('Asia/Jakarta')->year - 3);

        // KPI Summary Stats
        $pendingCount = $pendingLemburs->count();
        $totalDisetujui = PresensiLembur::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status_verifikasi', 'disetujui')
            ->count();
        $totalHonorDisetujui = (float) PresensiLembur::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status_verifikasi', 'disetujui')
            ->sum('nominal_honor_sesi');

        return view('admin.lembur.index', compact(
            'kegiatans',
            'pendingLemburs',
            'kategoriList',
            'pesertaOptions',
            'bulan',
            'tahun',
            'tahunOptions',
            'totalKegiatan',
            'pendingCount',
            'totalDisetujui',
            'totalHonorDisetujui'
        ));
    }

    /**
     * Tampilkan form pembuatan agenda rapat baru.
     */
    public function createRapat()
    {
        $kategoriList = KategoriLembur::aktif()->orderBy('nama_kategori')->get();
        $pesertaOptions = User::whereIn('role', ['admin', 'kepala_sekolah', 'tutor'])
            ->where('is_active', 1)
            ->orderBy('role')
            ->orderBy('nama_lengkap')
            ->get();

        return view('admin.lembur.create_rapat', compact('kategoriList', 'pesertaOptions'));
    }

    /**
     * Simpan agenda kegiatan rapat bersama dan buat presensi peserta undangan.
     */
    public function storeRapat(Request $request)
    {
        $validated = $request->validate([
            'kategori_lembur_id' => 'required|exists:kategori_lembur,id',
            'judul_kegiatan' => 'required|string|max:200',
            'deskripsi' => 'nullable|string|max:1000',
            'tgl_kegiatan' => 'required|date',
            'jam_mulai' => 'nullable',
            'jam_selesai' => 'nullable',
            'nominal_per_sesi' => 'nullable|numeric|min:0',
            'peserta_ids' => 'nullable|array',
            'peserta_ids.*' => 'exists:users,id',
        ]);

        try {
            $kegiatan = $this->lemburService->createKegiatanRapat($validated, (int) Auth::id());
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $rolePrefix = Auth::user()?->role === 'kepala_sekolah' ? 'kepsek' : 'admin';

        return redirect()->route($rolePrefix.'.lembur.index')
            ->with('success', "Agenda rapat '{$kegiatan->judul_kegiatan}' berhasil dijadwalkan.");
    }

    /**
     * Batalkan agenda rapat yang terjadwal.
     */
    public function batalkanRapat(Request $request, KegiatanLembur $kegiatan)
    {
        try {
            $this->lemburService->batalkanKegiatan($kegiatan, (int) Auth::id(), $request->input('alasan'));
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "Agenda rapat '{$kegiatan->judul_kegiatan}' berhasil dibatalkan.");
    }

    /**
     * Halaman Pengelolaan Master Kategori Lembur & Tarif.
     */
    public function kategoriIndex()
    {
        $kategoris = KategoriLembur::withCount('kegiatanLemburs')->orderBy('id')->get();

        return view('admin.lembur.kategori', compact('kategoris'));
    }

    /**
     * Simpan Kategori Lembur Baru.
     */
    public function storeKategori(Request $request)
    {
        $validated = $request->validate([
            'kode_kategori' => 'required|string|max:50|unique:kategori_lembur,kode_kategori',
            'nama_kategori' => 'required|string|max:150',
            'nominal_default' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string|max:500',
            'is_aktif' => 'nullable|boolean',
        ]);

        $validated['is_aktif'] = $request->has('is_aktif') ? (bool) $request->input('is_aktif') : true;

        KategoriLembur::create($validated);

        return redirect()->back()->with('success', "Kategori lembur '{$validated['nama_kategori']}' berhasil ditambahkan.");
    }

    /**
     * Aktifkan / Nonaktifkan Kategori Lembur.
     */
    public function toggleKategori(KategoriLembur $kategori)
    {
        $kategori->update(['is_aktif' => ! $kategori->is_aktif]);
        $statusLabel = $kategori->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()->with('success', "Kategori lembur '{$kategori->nama_kategori}' berhasil {$statusLabel}.");
    }

    /**
     * Verifikasi (Setujui / Tolak) Klaim Presensi Lembur Mandiri.
     */
    public function verifikasi(Request $request, int $id)
    {
        $presensi = PresensiLembur::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'catatan' => 'nullable|string|max:500',
        ]);

        try {
            $this->lemburService->verifikasiPresensiLembur(
                $presensi,
                $validated['status'],
                (int) Auth::id(),
                $validated['catatan'] ?? null
            );
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $statusText = $validated['status'] === 'disetujui' ? 'disetujui' : 'ditolak';

        return redirect()->back()->with('success', "Klaim lembur berhasil {$statusText}.");
    }
}
