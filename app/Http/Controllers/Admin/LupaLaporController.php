<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengajuanLupaLapor;
use App\Models\PresensiKaryawan;
use App\Services\PresensiService;
use App\Services\WebPushService;
use Illuminate\Http\Request;

class LupaLaporController extends Controller
{
    public function __construct(
        protected PresensiService $presensiService,
        protected WebPushService $webPushService
    ) {}

    /**
     * Tampilkan halaman verifikasi Lupa Lapor untuk Admin.
     */
    public function index(Request $request)
    {
        $query = PengajuanLupaLapor::with(['tutor.user', 'murid', 'siswa', 'user.magang'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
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
                $q->whereHas('tutor', fn ($t) => $t->where('nama_lengkap', 'like', "%{$cari}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', "%{$cari}%"))
                    ->orWhereHas('murid', fn ($m) => $m->where('nama_murid', 'like', "%{$cari}%"))
                    ->orWhereHas('siswa', fn ($s) => $s->where('nama_murid', 'like', "%{$cari}%"));
            });
        }

        $total = (clone $query)->count();
        $totalPending = PengajuanLupaLapor::where('status', 'pending')->count();
        $totalDisetujui = PengajuanLupaLapor::where('status', 'disetujui')->count();
        $totalDitolak = PengajuanLupaLapor::where('status', 'ditolak')->count();
        $items = $query->paginate(15)->withQueryString();

        return view('admin.lupa_lapor.index', compact(
            'items',
            'total',
            'totalPending',
            'totalDisetujui',
            'totalDitolak'
        ));
    }

    /**
     * Setujui pengajuan Lupa Lapor oleh Administrator.
     */
    public function setujui(Request $request, int $id)
    {
        $item = PengajuanLupaLapor::findOrFail($id);
        if ($item->status !== 'pending') {
            return back()->with('warning', 'Pengajuan Lupa Lapor ini sudah diverifikasi sebelumnya.');
        }

        if ($item->role === 'magang' || ! $item->tutor_id) {
            $item->status = 'disetujui';
            $item->catatan_kepsek = $request->input('catatan', 'Pengajuan disetujui oleh Administrator');
            $item->verifikator_id = auth()->id();
            $item->save();

            // Upsert presensi_karyawan untuk peserta magang
            $presensi = PresensiKaryawan::where('user_id', $item->user_id)
                ->whereDate('tgl_presensi', $item->tanggal)
                ->first() ?? new PresensiKaryawan([
                    'user_id' => $item->user_id,
                    'tgl_presensi' => $item->tanggal,
                ]);
            $presensi->jam_mulai = $presensi->jam_mulai ?: $item->jam_mulai;
            $presensi->jam_selesai = $item->jam_selesai;
            $presensi->status = 'hadir';
            $presensi->status_kehadiran = 'H';
            $presensi->foto_selesai = $presensi->foto_selesai ?: ($item->foto_bukti ?: ($presensi->foto_mulai ?: 'system_approved'));
            $presensi->save();

            // Kirim Web Push ke User Magang
            if ($item->user_id) {
                $this->webPushService->sendToUser($item->user_id, [
                    'title' => '✅ Pengajuan Lupa Lapor Magang Disetujui',
                    'body' => 'Pengajuan kehadiran retroaktif Anda untuk tanggal '.$item->tanggal.' telah disahkan oleh Administrator.',
                    'url' => route('magang.lupa-lapor'),
                ]);
            }

            return back()->with('success', 'Pengajuan Lupa Lapor Magang berhasil disetujui & presensi kerja disahkan.');
        }

        $item->status = 'disetujui';
        $item->catatan_kepsek = $request->input('catatan', 'Pengajuan disetujui oleh Administrator');
        $item->verifikator_id = auth()->id();
        $item->save();

        $this->presensiService->syncApprovedAttendance(
            tutorId: $item->tutor_id,
            muridIds: (int) ($item->murid_id ?: $item->siswa_id),
            startDateStr: $item->tanggal,
            status: 'hadir',
            jamMulai: $item->jam_mulai,
            jamSelesai: $item->jam_selesai,
            materi: 'Pengajuan Lupa Lapor Disetujui Administrator: '.$item->alasan
        );

        // Kirim Web Push Notification ke Tutor
        $tutorUserId = $item->tutor?->user_id ?? $item->tutor_id;
        if ($tutorUserId) {
            $this->webPushService->sendToUser($tutorUserId, [
                'title' => '✅ Pengajuan Lupa Lapor Disetujui',
                'body' => 'Pengajuan Lupa Lapor Anda untuk tanggal '.$item->tanggal.' telah disetujui oleh Administrator.',
                'url' => route('tutor.lupa-lapor'),
            ]);
        }

        return back()->with('success', 'Pengajuan Lupa Lapor berhasil disetujui & presensi disinkronkan.');
    }

    /**
     * Tolak pengajuan Lupa Lapor oleh Administrator.
     */
    public function tolak(Request $request, int $id)
    {
        $item = PengajuanLupaLapor::findOrFail($id);
        if ($item->status !== 'pending') {
            return back()->with('warning', 'Pengajuan Lupa Lapor ini sudah diverifikasi sebelumnya.');
        }

        $item->status = 'ditolak';
        $item->catatan_kepsek = $request->input('catatan', 'Pengajuan ditolak oleh Administrator');
        $item->verifikator_id = auth()->id();
        $item->save();

        if ($item->role === 'magang' || ! $item->tutor_id) {
            if ($item->user_id) {
                $this->webPushService->sendToUser($item->user_id, [
                    'title' => '❌ Pengajuan Lupa Lapor Magang Ditolak',
                    'body' => 'Pengajuan kehadiran Anda untuk tanggal '.$item->tanggal.' ditolak oleh Administrator. Catatan: '.$item->catatan_kepsek,
                    'url' => route('magang.lupa-lapor'),
                ]);
            }

            return back()->with('warning', 'Pengajuan Lupa Lapor Magang ditolak oleh Administrator.');
        }

        // Kirim Web Push Notification ke Tutor
        $tutorUserId = $item->tutor?->user_id ?? $item->tutor_id;
        if ($tutorUserId) {
            $this->webPushService->sendToUser($tutorUserId, [
                'title' => '❌ Pengajuan Lupa Lapor Ditolak',
                'body' => 'Pengajuan Lupa Lapor Anda untuk tanggal '.$item->tanggal.' ditolak oleh Administrator. Catatan: '.$item->catatan_kepsek,
                'url' => route('tutor.lupa-lapor'),
            ]);
        }

        return back()->with('warning', 'Pengajuan Lupa Lapor ditolak oleh Administrator.');
    }

    /**
     * Hapus arsip pengajuan Lupa Lapor.
     */
    public function destroy(int $id)
    {
        PengajuanLupaLapor::findOrFail($id)->delete();

        return back()->with('success', 'Data pengajuan Lupa Lapor berhasil dihapus.');
    }
}
