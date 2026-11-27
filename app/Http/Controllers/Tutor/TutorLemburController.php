<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PresensiLembur;
use App\Services\LemburService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TutorLemburController extends Controller
{
    public function __construct(protected LemburService $lemburService) {}

    /**
     * Halaman Utama Presensi Rapat & Riwayat Lembur Tutor.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // 1. Agenda Rapat Hari Ini / Mendatang yang Relevan
        $agendaRapats = KegiatanLembur::with(['kategoriLembur', 'penyelenggara', 'presensiLemburs' => fn ($q) => $q->where('user_id', $user->id)])
            ->whereDate('tgl_kegiatan', '>=', $today)
            ->where('status', '!=', 'dibatalkan')
            ->orderBy('tgl_kegiatan')
            ->orderBy('jam_mulai')
            ->get();

        // 2. Riwayat Presensi Lembur & Rapat Tutor
        $riwayats = PresensiLembur::with(['kegiatanLembur.kategoriLembur'])
            ->where('user_id', $user->id)
            ->orderByDesc('tgl_presensi')
            ->orderByDesc('id')
            ->paginate(15);

        // 3. Kategori Lembur untuk Pengajuan Mandiri
        $kategoris = KategoriLembur::aktif()->orderBy('nama_kategori')->get();

        // 4. KPI Ringkasan Lembur Tutor
        $totalSesiDisetujui = PresensiLembur::where('user_id', $user->id)
            ->where('status_verifikasi', 'disetujui')
            ->count();
        $totalHonorLembur = (float) PresensiLembur::where('user_id', $user->id)
            ->where('status_verifikasi', 'disetujui')
            ->sum('nominal_honor_sesi');
        $pendingCount = PresensiLembur::where('user_id', $user->id)
            ->where('status_verifikasi', 'menunggu')
            ->count();

        return view('tutor.lembur', compact(
            'agendaRapats',
            'riwayats',
            'kategoris',
            'totalSesiDisetujui',
            'totalHonorLembur',
            'pendingCount'
        ));
    }

    /**
     * Check-in Kehadiran Rapat Terjadwal.
     */
    public function checkInRapat(Request $request, KegiatanLembur $kegiatan)
    {
        $user = Auth::user();

        $photoPath = null;
        if ($request->hasFile('foto_bukti')) {
            $photoPath = $request->file('foto_bukti')->store('bukti_lembur', 'public');
        }

        try {
            $this->lemburService->checkInRapat(
                $kegiatan,
                $user,
                $photoPath,
                $request->input('catatan')
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "Kehadiran pada '{$kegiatan->judul_kegiatan}' berhasil dicatat.");
    }

    /**
     * Pengajuan Lembur / Kegiatan Tambahan Mandiri.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kategori_lembur_id' => 'required|exists:kategori_lembur,id',
            'judul_kegiatan' => 'nullable|string|max:200',
            'tgl_presensi' => 'required|date',
            'jam_masuk' => 'nullable',
            'jam_keluar' => 'nullable',
            'catatan_kegiatan' => 'required|string|max:1000',
            'foto_bukti' => 'nullable|image|max:3072',
        ]);

        if ($request->hasFile('foto_bukti')) {
            $validated['foto_bukti'] = $request->file('foto_bukti')->store('bukti_lembur', 'public');
        }

        $this->lemburService->submitPengajuanLemburMandiri(Auth::user(), $validated);

        return redirect()->back()->with('success', 'Pengajuan lembur berhasil dikirimkan dan menunggu persetujuan pimpinan.');
    }
}
