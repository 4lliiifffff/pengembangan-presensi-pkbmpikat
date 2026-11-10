<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\PengajuanLupaLapor;
use App\Models\PresensiKaryawan;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LupaLaporController extends Controller
{
    public function __construct(protected WebPushService $webPushService) {}

    /**
     * Tampilkan formulir pengajuan lupa lapor dan riwayat pengajuan mandiri peserta magang.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Riwayat pengajuan lupa lapor milik peserta magang ini
        $riwayat = PengajuanLupaLapor::where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $approvedLupaDates = PengajuanLupaLapor::where('user_id', $user->id)
            ->where('status', 'disetujui')
            ->pluck('tanggal')
            ->toArray();

        // Deteksi daftar presensi lampau peserta magang yang belum di-checkout & belum disetujui
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $unclosedPastPresensis = PresensiKaryawan::where('user_id', $user->id)
            ->whereDate('tgl_presensi', '<', $today)
            ->where(function ($q) {
                $q->whereNotNull('foto_mulai')->orWhereNotNull('jam_mulai');
            })
            ->whereNull('jam_selesai')
            ->whereNull('foto_selesai')
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['izin', 'sakit']);
            })
            ->whereNotIn('tgl_presensi', $approvedLupaDates)
            ->orderByDesc('tgl_presensi')
            ->get();

        $selectedTanggal = $request->query('tanggal');
        $selectedJamMulai = $request->query('jam_mulai');

        return view('magang.lupa_lapor', compact(
            'riwayat',
            'unclosedPastPresensis',
            'selectedTanggal',
            'selectedJamMulai'
        ));
    }

    /**
     * Simpan formulir pengajuan lupa lapor baru dari peserta magang.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:3072'],
        ], [
            'tanggal.required' => 'Tanggal presensi wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal presensi tidak boleh di masa depan.',
            'jam_mulai.required' => 'Jam mulai piket wajib diisi.',
            'jam_selesai.required' => 'Jam selesai pulang wajib diisi.',
            'jam_selesai.after' => 'Jam selesai pulang harus lebih lambat dari jam mulai.',
            'alasan.required' => 'Alasan kendala lupa lapor wajib diisi.',
            'alasan.min' => 'Alasan wajib diisi minimal 10 karakter.',
            'foto_bukti.image' => 'Berkas bukti harus berupa gambar (JPG, PNG).',
            'foto_bukti.max' => 'Ukuran berkas bukti maksimal 3 MB.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto_bukti')) {
            $fotoPath = $request->file('foto_bukti')->store('lupa_lapor', 'public');
        }

        PengajuanLupaLapor::create([
            'user_id' => $user->id,
            'role' => 'magang',
            'tutor_id' => null,
            'murid_id' => null,
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'].':00',
            'jam_selesai' => $data['jam_selesai'].':00',
            'alasan' => $data['alasan'],
            'foto_bukti' => $fotoPath,
            'status' => 'pending',
        ]);

        // Kirim Web Push Notification ke Manajemen Lembaga (Admin & Kepsek)
        $this->webPushService->sendToManagement([
            'title' => '⏰ Pengajuan Lupa Lapor Magang',
            'body' => ($user->nama_lengkap ?? 'Peserta Magang').' mengajukan permohonan kehadiran retroaktif untuk tanggal '.$data['tanggal'].'.',
            'url' => route('admin.lupa-lapor.index'),
        ]);

        return redirect()->route('magang.lupa-lapor')
            ->with('success', 'Permohonan lupa lapor berhasil diajukan dan sedang menunggu verifikasi Administrator/Pembina.');
    }

    /**
     * Batalkan/hapus pengajuan lupa lapor (hanya jika masih pending).
     */
    public function destroy(int $id)
    {
        $user = Auth::user();

        $item = PengajuanLupaLapor::where('id', $id)
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $item->delete();

        return redirect()->route('magang.lupa-lapor')
            ->with('success', 'Permohonan lupa lapor berhasil dibatalkan.');
    }
}
