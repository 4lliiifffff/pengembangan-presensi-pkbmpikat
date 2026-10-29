<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalKerja;
use App\Models\PengaturanPresensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PengaturanPresensiController extends Controller
{
    /**
     * Tampilkan halaman panel Pengaturan Waktu & Toleransi Presensi Terpusat.
     */
    public function index(): View
    {
        $record = PengaturanPresensi::current();
        $settings = PengaturanPresensi::getSettings();

        $totalShifts = JadwalKerja::count();
        $activeShifts = JadwalKerja::where('is_aktif', true)->count();

        return view('admin.pengaturan_presensi.index', [
            'record' => $record,
            'settings' => $settings,
            'totalShifts' => $totalShifts,
            'activeShifts' => $activeShifts,
        ]);
    }

    /**
     * Simpan perubahan kebijakan toleransi waktu presensi secara terpusat & sinkronkan ke seluruh shift.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'earliest_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'early_checkout_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'min_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],
            'strict_schedule_gating' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'earliest_minutes.required' => 'Batas awal buka presensi masuk wajib diisi (dalam menit).',
            'tolerance_minutes.required' => 'Toleransi keterlambatan masuk wajib diisi (dalam menit).',
            'early_checkout_minutes.required' => 'Batas waktu presensi pulang sebelum jam selesai wajib diisi (dalam menit).',
        ]);

        $payload = [
            'earliest_minutes' => (int) $validated['earliest_minutes'],
            'tolerance_minutes' => (int) $validated['tolerance_minutes'],
            'early_checkout_minutes' => (int) $validated['early_checkout_minutes'],
            'min_duration_minutes' => isset($validated['min_duration_minutes'])
                ? (int) $validated['min_duration_minutes']
                : max(1, 120 - (int) $validated['early_checkout_minutes']),
            'strict_schedule_gating' => $request->boolean('strict_schedule_gating'),
            'keterangan' => $validated['keterangan'] ?? null,
            'updated_by' => Auth::id(),
        ];

        $record = PengaturanPresensi::current();
        if ($record) {
            $record->update($payload);
        } else {
            PengaturanPresensi::create($payload);
        }

        // Standardisasi otomatis ke seluruh master shift kerja magang agar tidak ada redundansi atau bentrok
        JadwalKerja::query()->update([
            'earliest_minutes' => $payload['earliest_minutes'],
            'tolerance_minutes' => $payload['tolerance_minutes'],
        ]);

        return redirect()
            ->route('admin.pengaturan-presensi.index')
            ->with('success', 'Pengaturan toleransi waktu presensi berhasil diperbarui dan diseragamkan ke seluruh sistem (Tutor, Murid, dan Magang).');
    }
}
