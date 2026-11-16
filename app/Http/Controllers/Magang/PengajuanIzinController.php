<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\PengajuanIzinSakit;
use App\Models\PresensiKaryawan;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PengajuanIzinController extends Controller
{
    public function __construct(protected WebPushService $webPushService) {}

    /**
     * Tampilkan formulir pengajuan & riwayat izin/sakit milik peserta magang.
     */
    public function index()
    {
        $user = Auth::user();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $riwayat = PengajuanIzinSakit::where('user_id', $user->id)
            ->where('role', 'magang')
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id')
            ->get();

        // Presensi hari ini (untuk konteks status & mencegah pengajuan ganda)
        $todayPresensi = PresensiKaryawan::where('user_id', $user->id)
            ->whereDate('tgl_presensi', $today)
            ->first();

        $ringkasan = [
            'total' => $riwayat->count(),
            'pending' => $riwayat->where('status', 'pending')->count(),
            'disetujui' => $riwayat->where('status', 'disetujui')->count(),
            'ditolak' => $riwayat->where('status', 'ditolak')->count(),
        ];

        return view('magang.pengajuan_izin', compact('riwayat', 'ringkasan', 'todayPresensi', 'today'));
    }

    /**
     * Simpan pengajuan izin/sakit baru dari peserta magang.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'jenis' => ['required', 'in:izin,sakit'],
            'tgl_mulai' => ['required', 'date', 'before_or_equal:tgl_selesai'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
            'dokumen_surat' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'jenis.required' => 'Jenis pengajuan wajib dipilih.',
            'jenis.in' => 'Jenis pengajuan tidak valid.',
            'tgl_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tgl_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.min' => 'Alasan minimal 10 karakter.',
            'dokumen_surat.mimes' => 'Dokumen surat harus format PDF, JPG, JPEG, atau PNG.',
            'dokumen_surat.max' => 'Ukuran file dokumen maksimal 2MB.',
        ]);

        // Cegah pengajuan tumpang tindih yang masih pending/disetujui
        $bentrok = PengajuanIzinSakit::where('user_id', $user->id)
            ->where('role', 'magang')
            ->whereIn('status', ['pending', 'disetujui'])
            ->where(function ($q) use ($data) {
                $q->whereBetween('tgl_mulai', [$data['tgl_mulai'], $data['tgl_selesai']])
                    ->orWhereBetween('tgl_selesai', [$data['tgl_mulai'], $data['tgl_selesai']])
                    ->orWhere(function ($sub) use ($data) {
                        $sub->where('tgl_mulai', '<=', $data['tgl_mulai'])
                            ->where('tgl_selesai', '>=', $data['tgl_selesai']);
                    });
            })
            ->exists();

        if ($bentrok) {
            return back()->withInput()->with('warning', 'Terdapat pengajuan izin/sakit lain pada rentang tanggal tersebut yang masih menunggu verifikasi atau sudah disetujui.');
        }

        $path = null;
        if ($request->hasFile('dokumen_surat')) {
            $path = $request->file('dokumen_surat')->store('dokumen_izin', 'public');
        }

        PengajuanIzinSakit::create([
            'user_id' => $user->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => $data['jenis'],
            'tgl_mulai' => $data['tgl_mulai'],
            'tgl_selesai' => $data['tgl_selesai'],
            'alasan' => $data['alasan'],
            'dokumen_surat' => $path,
            'status' => 'pending',
        ]);

        $this->webPushService->sendToManagement([
            'title' => '📋 Pengajuan '.ucfirst($data['jenis']).' Magang Baru',
            'body' => ($user->nama_lengkap ?? 'Peserta Magang').' mengajukan '.$data['jenis'].' ('.$data['tgl_mulai'].'). Alasan: '.Str::limit($data['alasan'], 60),
            'url' => route('admin.pengajuan-izin'),
        ]);

        return redirect()->route('magang.pengajuan-izin')
            ->with('success', 'Pengajuan '.ucfirst($data['jenis']).' berhasil dikirim dan menunggu verifikasi Pembina / Administrator.');
    }

    /**
     * Batalkan pengajuan (hanya jika masih pending).
     */
    public function destroy(int $id)
    {
        $user = Auth::user();

        $pengajuan = PengajuanIzinSakit::where('id', $id)
            ->where('user_id', $user->id)
            ->where('role', 'magang')
            ->where('status', 'pending')
            ->firstOrFail();

        $pengajuan->delete();

        return redirect()->route('magang.pengajuan-izin')
            ->with('success', 'Pengajuan berhasil dibatalkan/dihapus.');
    }
}
