<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\JadwalKerjaKaryawan;
use App\Models\LokasiPresensi;
use App\Models\PengajuanLupaLapor;
use App\Models\PresensiKaryawan;
use App\Services\GeofencingService;
use App\Services\ShiftPresensiService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MagangPresensiController extends Controller
{
    public function __construct(
        protected WebPushService $webPushService,
        protected ShiftPresensiService $shiftService
    ) {}

    /**
     * Tampilkan form presensi foto kamera & lokasi GPS untuk mahasiswa magang.
     */
    public function index(): View
    {
        return $this->foto();
    }

    public function foto(?ShiftPresensiService $shiftService = null): View
    {
        $shiftService = $shiftService ?? $this->shiftService;
        $user = Auth::user();
        $magang = $user->magang;
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $activeSesi = PresensiKaryawan::where('user_id', $user->id)
            ->whereDate('tgl_presensi', $today)
            ->whereNotNull('foto_mulai')
            ->whereNull('foto_selesai')
            ->first();

        $todayPresensi = PresensiKaryawan::where('user_id', $user->id)
            ->whereDate('tgl_presensi', $today)
            ->first();

        // Cek apakah ada jadwal khusus (WFH/WFO & shift kerja) yang ditetapkan Admin untuk hari ini
        $jadwalKaryawan = JadwalKerjaKaryawan::with('jadwalKerja')
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();
        $isWfhToday = (bool) ($jadwalKaryawan?->isWfh());
        $isBypassRadius = $isWfhToday;
        $preferredShiftKey = $jadwalKaryawan?->jadwal_kerja_id
            ? (string) $jadwalKaryawan->jadwal_kerja_id
            : null;

        $lokasiPresensis = LokasiPresensi::active()->orderBy('nama_lokasi')->get();
        $kantorLat = (float) config('lokasi.sekolah_lat', -6.9308526492339295);
        $kantorLng = (float) config('lokasi.sekolah_lng', 107.60746330217363);
        $radius = (int) config('lokasi.radius_meter', 100);
        $shiftEval = $shiftService->evaluateCheckIn(
            Carbon::now('Asia/Jakarta'),
            $preferredShiftKey,
            null,
            null,
            $user
        );
        $checkOutEligibility = $activeSesi
            ? $shiftService->calculateMagangCheckOutEligibility($activeSesi)
            : null;

        $approvedLupaDates = PengajuanLupaLapor::where('user_id', $user->id)
            ->where('status', 'disetujui')
            ->pluck('tanggal')
            ->toArray();

        $unclosedPastSession = PresensiKaryawan::with('lokasiPresensi')
            ->where('user_id', $user->id)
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
            ->orderByDesc('id')
            ->first();

        return view('magang.presensi_foto', [
            'user' => $user,
            'magang' => $magang,
            'today' => $today,
            'activeSesi' => $activeSesi,
            'globalActiveSesi' => $activeSesi,
            'checkOutEligibility' => $checkOutEligibility,
            'todayPresensi' => $todayPresensi,
            'lokasiPresensis' => $lokasiPresensis,
            'kantorLat' => $kantorLat,
            'kantorLng' => $kantorLng,
            'radius' => $radius,
            'shiftEval' => $shiftEval,
            'unclosedPastSession' => $unclosedPastSession,
            'jadwalKaryawan' => $jadwalKaryawan,
            'isWfhToday' => $isWfhToday,
            'isBypassRadius' => $isBypassRadius,
        ]);
    }

    /**
     * Proses Clock-In (Absen Masuk) dan Clock-Out (Absen Pulang) Magang.
     */
    public function store(Request $request, GeofencingService $geofencingService, ShiftPresensiService $shiftService): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'mode' => ['required', Rule::in(['mulai', 'selesai'])],
            'lokasi_presensi_id' => ['nullable', 'exists:lokasi_presensi,id'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'lokasi_akurasi' => ['nullable', 'numeric'],
            'is_mocked' => ['nullable', 'boolean'],
            'is_mock_location' => ['nullable', 'boolean'],
        ], [
            'foto.required' => 'Silahkan ambil foto kehadiran terlebih dahulu.',
            'foto.image' => 'Berkas foto tidak valid.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 5MB.',
        ]);

        $accuracy = isset($validated['lokasi_akurasi']) ? (float) $validated['lokasi_akurasi'] : null;
        $isMocked = $request->boolean('is_mock_location') || $request->boolean('is_mocked');

        // Validasi Anti-Fake GPS & Integritas Sinyal Lokasi
        $antiMockCheck = $geofencingService->validateGpsIntegrity($validated['lokasi'] ?? null, $accuracy, $isMocked);
        if (! $antiMockCheck['is_valid']) {
            return back()->with('warning', $antiMockCheck['message']);
        }

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $waktuServer = $now->format('H:i:s');
        $dir = 'presensi_magang/'.$user->id.'/'.$today;

        // Cek apakah ada jadwal khusus (WFH/WFO & shift kerja) yang ditetapkan Admin untuk hari ini
        $jadwalKaryawan = JadwalKerjaKaryawan::with('jadwalKerja')
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();
        $isWfhToday = (bool) ($jadwalKaryawan?->isWfh());
        $isBypassRadius = $isWfhToday;
        $preferredShiftKey = $jadwalKaryawan?->jadwal_kerja_id
            ? (string) $jadwalKaryawan->jadwal_kerja_id
            : null;

        $existingSesi = PresensiKaryawan::where('user_id', $user->id)
            ->whereDate('tgl_presensi', $today)
            ->orderByDesc('id')
            ->first();

        // ─────────────────────────────────────────────
        //  MODE: MULAI (Absen Masuk)
        // ─────────────────────────────────────────────
        if ($validated['mode'] === 'mulai') {
            if ($existingSesi && ! $existingSesi->foto_selesai) {
                return back()->with('warning', 'Presensi masuk hari ini masih berjalan. Silahkan lakukan absen pulang.');
            }

            if ($existingSesi && $existingSesi->foto_selesai) {
                return back()->with('warning', 'Anda sudah menyelesaikan presensi masuk dan pulang hari ini.');
            }

            // Validasi Geofencing berdasarkan titik lokasi yang dipilih (dibypass jika WFH)
            $lokasiPresensiId = isset($validated['lokasi_presensi_id']) ? (int) $validated['lokasi_presensi_id'] : null;
            $geofenceCheck = $geofencingService->checkSelectedLokasiRadius(
                $validated['lokasi'] ?? null,
                $lokasiPresensiId,
                null,
                null,
                null,
                $isBypassRadius
            );
            if (! $geofenceCheck['is_valid']) {
                return back()->with('warning', $geofenceCheck['message']);
            }

            $shiftEval = $shiftService->evaluateCheckIn(
                $now,
                $preferredShiftKey,
                null,
                null,
                $user
            );

            $file = $request->file('foto');
            $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
            $filename = 'masuk_'.time().'_'.substr(md5(uniqid((string) $user->id, true)), 0, 8).'.'.$ext;
            $path = Storage::disk('public')->putFileAs($dir, $file, $filename);

            $catatanWfh = $isWfhToday
                ? ($jadwalKaryawan->keterangan ?: 'Jadwal WFH ditetapkan oleh Administrator')
                : null;
            $shiftNama = $isWfhToday
                ? ($shiftEval['shift_nama'].' (WFH)')
                : $shiftEval['shift_nama'];

            $created = DB::transaction(function () use ($user, $today, $jadwalKaryawan, $shiftEval, $lokasiPresensiId, $waktuServer, $path, $validated, $accuracy, $isMocked, $isWfhToday, $catatanWfh, $shiftNama) {
                $lockedExisting = PresensiKaryawan::where('user_id', $user->id)
                    ->whereDate('tgl_presensi', $today)
                    ->lockForUpdate()
                    ->first();

                if ($lockedExisting) {
                    return null;
                }

                return PresensiKaryawan::create([
                    'user_id' => $user->id,
                    'jadwal_kerja_id' => $jadwalKaryawan?->jadwal_kerja_id ?? ($shiftEval['jadwal_kerja_id'] ?? null),
                    'lokasi_presensi_id' => $lokasiPresensiId,
                    'tgl_presensi' => $today,
                    'jam_mulai' => $waktuServer,
                    'foto_mulai' => $path,
                    'lokasi_mulai' => $validated['lokasi'] ?? null,
                    'lokasi_akurasi' => $accuracy,
                    'is_mocked' => $isMocked,
                    'status' => 'hadir',
                    'is_wfh' => $isWfhToday,
                    'catatan_wfh' => $catatanWfh,
                    'shift_nama' => $shiftNama,
                    'status_kehadiran' => $shiftEval['status_kehadiran'],
                    'menit_keterlambatan' => $shiftEval['menit_keterlambatan'],
                ]);
            });

            if (! $created) {
                return back()->with('warning', 'Presensi masuk hari ini sudah tercatat.');
            }

            $modaLabel = $isWfhToday ? ' (WFH)' : '';

            // Web Push Notification Konfirmasi ke HP Magang
            $this->webPushService->sendToUser($user, [
                'title' => '📸 Presensi Masuk'.$modaLabel.' Berhasil',
                'body' => 'Presensi masuk magang/PKL'.$modaLabel.' berhasil dicatat pada pukul '.$waktuServer.'. '.$shiftEval['pesan'],
                'url' => route('magang.presensi'),
            ]);

            $wfhPesan = $isWfhToday ? ' [Moda: Work From Home (Bebas Radius)]' : '';

            return redirect()
                ->route('magang.dashboard')
                ->with('success', 'Presensi masuk'.$modaLabel.' berhasil dicatat pada pukul '.$waktuServer.'.'.$wfhPesan.' '.$shiftEval['pesan']);
        }

        // ─────────────────────────────────────────────
        //  MODE: SELESAI (Absen Pulang)
        // ─────────────────────────────────────────────
        if (! $existingSesi || ! $existingSesi->foto_mulai) {
            return back()->with('warning', 'Presensi pulang harus setelah melakukan presensi masuk.');
        }

        if ($existingSesi->foto_selesai) {
            return back()->with('warning', 'Presensi pulang hari ini sudah tercatat.');
        }

        // Validasi waktu kepulangan magang sesuai kebijakan toleransi waktu presensi
        $checkOutEval = $shiftService->calculateMagangCheckOutEligibility($existingSesi, $now);
        if (! $checkOutEval['bisa_pulang']) {
            return back()->with('warning', $checkOutEval['pesan']);
        }

        $file = $request->file('foto');
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'keluar_'.time().'_'.substr(md5(uniqid((string) $user->id, true)), 0, 8).'.'.$ext;
        $path = Storage::disk('public')->putFileAs($dir, $file, $filename);

        $existingSesi->update([
            'jam_selesai' => $waktuServer,
            'foto_selesai' => $path,
            'lokasi_selesai' => $validated['lokasi'] ?? null,
        ]);

        $isWfhSession = (bool) ($existingSesi->is_wfh || $isWfhToday);
        $modaLabel = $isWfhSession ? ' (WFH)' : '';

        // Web Push Notification Konfirmasi Pulang
        $this->webPushService->sendToUser($user, [
            'title' => '📸 Presensi Pulang'.$modaLabel.' Berhasil',
            'body' => 'Presensi pulang magang/PKL'.$modaLabel.' berhasil dicatat pada pukul '.$waktuServer.'. Terima kasih atas kontribusi Anda hari ini!',
            'url' => route('magang.riwayat'),
        ]);

        return redirect()
            ->route('magang.dashboard')
            ->with('success', 'Presensi pulang'.$modaLabel.' berhasil dicatat pada pukul '.$waktuServer.'.');
    }
}
