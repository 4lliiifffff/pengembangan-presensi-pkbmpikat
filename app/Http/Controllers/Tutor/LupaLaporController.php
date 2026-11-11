<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tutor\Concerns\ResolvesTutor;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LupaLaporController extends Controller
{
    use ResolvesTutor;

    public function __construct(protected WebPushService $webPushService) {}

    /**
     * Tampilkan form + riwayat pengajuan milik tutor yang sedang login.
     */
    public function index()
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Profil tutor belum terhubung ke akun ini.');
        }

        // Daftar murid bimbingan tutor ini (atau yang belum memiliki tutor tetap)
        $siswaList = Siswa::with('relKelas')
            ->where(function ($q) use ($tutor) {
                $q->where('tutor_id', $tutor->id)->orWhereNull('tutor_id');
            })
            ->orderBy('nama_murid')
            ->get();
        $muridList = $siswaList;

        // Riwayat pengajuan milik tutor ini, terbaru dulu
        $riwayat = PengajuanLupaLapor::with(['murid', 'siswa'])
            ->where('tutor_id', $tutor->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $approvedLupaDates = PengajuanLupaLapor::where('tutor_id', $tutor->id)
            ->where('status', 'disetujui')
            ->pluck('tanggal')
            ->toArray();

        // Sesi lampau yang belum checkout & belum disetujui
        $unclosedPastPresensis = Presensi::with(['murid', 'siswa'])
            ->where('tutor_id', $tutor->id)
            ->whereDate('tgl_presensi', '<', now('Asia/Jakarta')->toDateString())
            ->where(function ($q) {
                $q->whereNotNull('foto_mulai')->orWhereNotNull('jam_mulai');
            })
            ->whereNull('jam_selesai')
            ->whereNull('foto_selesai')
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['izin', 'sakit', 'alpha']);
            })
            ->whereNotIn('tgl_presensi', $approvedLupaDates)
            ->orderByDesc('tgl_presensi')
            ->get();

        return view('tutor.lupa_lapor', compact('siswaList', 'muridList', 'riwayat', 'unclosedPastPresensis'));
    }

    /**
     * Simpan pengajuan baru.
     */
    public function store(Request $request)
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Profil tutor belum terhubung ke akun ini.');
        }

        if (! $request->filled('siswa_id') && $request->filled('murid_id')) {
            $request->merge(['siswa_id' => $request->input('murid_id')]);
        }

        $data = $request->validate([
            'siswa_id' => [
                'required',
                'exists:murid,id',
                function (string $attribute, mixed $value, \Closure $fail) use ($tutor): void {
                    $murid = Siswa::find($value);
                    if ($murid && $murid->tutor_id !== null && (int) $murid->tutor_id !== (int) $tutor->id) {
                        $fail('Anda tidak dapat mengajukan lupa lapor untuk murid milik tutor lain.');
                    }
                },
            ],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:3072'],
        ], [
            'siswa_id.required' => 'Pilih murid terlebih dahulu.',
            'siswa_id.exists' => 'Murid tidak ditemukan.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.min' => 'Alasan minimal 10 karakter.',
            'foto_bukti.image' => 'Berkas bukti harus berupa gambar (JPG, PNG).',
            'foto_bukti.max' => 'Ukuran berkas bukti maksimal 3 MB.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto_bukti')) {
            $fotoPath = $request->file('foto_bukti')->store('lupa_lapor', 'public');
        }

        PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $data['siswa_id'],
            'siswa_id' => $data['siswa_id'],
            'user_id' => Auth::id(),
            'role' => 'tutor',
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'alasan' => $data['alasan'],
            'foto_bukti' => $fotoPath,
            'status' => 'pending',
        ]);

        // Kirim Web Push Notification ke Kepala Sekolah & Admin
        $this->webPushService->sendToManagement([
            'title' => '⏰ Pengajuan Lupa Lapor Baru',
            'body' => ($tutor->nama_lengkap ?? 'Tutor').' mengajukan permohonan lupa lapor presensi untuk tanggal '.$data['tanggal'].'.',
            'url' => route('kepsek.lupa-lapor'),
        ]);

        return redirect()->route('tutor.lupa-lapor')
            ->with('success', 'Pengajuan lupa lapor berhasil dikirim dan menunggu persetujuan Kepala Sekolah.');
    }

    /**
     * Hapus pengajuan (hanya milik tutor sendiri dan jika masih pending).
     */
    public function destroy(int $id)
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Profil tutor belum terhubung ke akun ini.');
        }

        $item = PengajuanLupaLapor::where('id', $id)
            ->where('tutor_id', $tutor->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $item->delete();

        return redirect()->route('tutor.lupa-lapor')
            ->with('success', 'Pengajuan berhasil dihapus.');
    }
}
