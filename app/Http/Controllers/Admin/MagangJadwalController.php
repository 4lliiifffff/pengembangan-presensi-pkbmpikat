<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalKerja;
use App\Models\JadwalKerjaKaryawan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MagangJadwalController extends Controller
{
    /**
     * Tampilkan kalender dan daftar penugasan jadwal kerja / WFH untuk peserta magang tertentu.
     */
    public function index(User $magang, Request $request): View
    {
        abort_if($magang->role !== 'magang', 404, 'Pengguna bukan peserta magang.');

        $magang->load('magang');

        $query = JadwalKerjaKaryawan::with(['jadwalKerja', 'creator'])
            ->where('user_id', $magang->id);

        if ($request->filled('moda')) {
            $query->where('moda_kerja', $request->moda);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('tanggal', [$request->start_date, $request->end_date]);
        }

        $jadwals = $query->orderByDesc('tanggal')->paginate(15)->withQueryString();

        $shifts = JadwalKerja::where('is_aktif', true)->orderBy('urutan')->get();

        $totalWfh = JadwalKerjaKaryawan::where('user_id', $magang->id)->where('moda_kerja', 'wfh')->count();
        $totalWfo = JadwalKerjaKaryawan::where('user_id', $magang->id)->where('moda_kerja', 'wfo')->count();

        return view('admin.magang.jadwal', compact('magang', 'jadwals', 'shifts', 'totalWfh', 'totalWfo'));
    }

    /**
     * Simpan penugasan jadwal kerja / status WFH untuk tanggal tertentu atau rentang tanggal.
     */
    public function store(User $magang, Request $request): RedirectResponse
    {
        abort_if($magang->role !== 'magang', 404, 'Pengguna bukan peserta magang.');

        $validated = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'moda_kerja' => ['required', 'in:wfo,wfh'],
            'jadwal_kerja_id' => ['nullable', 'exists:jadwal_kerja,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_mulai.required' => 'Tanggal mulai wajib dipilih.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'moda_kerja.required' => 'Moda kerja (WFO/WFH) wajib dipilih.',
        ]);

        $startDate = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $endDate = ! empty($validated['tanggal_selesai'])
            ? Carbon::parse($validated['tanggal_selesai'])->startOfDay()
            : $startDate->copy();

        if ($startDate->diffInDays($endDate) > 366) {
            return back()->withInput()->withErrors([
                'tanggal_selesai' => 'Rentang tanggal penugasan jadwal tidak boleh melebihi 366 hari sekaligus.',
            ]);
        }

        $period = CarbonPeriod::create($startDate, $endDate);
        $count = 0;

        DB::transaction(function () use ($period, $magang, $validated, &$count) {
            foreach ($period as $date) {
                JadwalKerjaKaryawan::updateOrCreate(
                    [
                        'user_id' => $magang->id,
                        'tanggal' => $date->toDateString(),
                    ],
                    [
                        'moda_kerja' => $validated['moda_kerja'],
                        'jadwal_kerja_id' => $validated['jadwal_kerja_id'] ?? null,
                        'keterangan' => $validated['keterangan'] ?? null,
                        'created_by' => Auth::id(),
                    ]
                );
                $count++;
            }
        });

        $modaLabel = strtoupper($validated['moda_kerja']);
        $magangNama = $magang->nama_lengkap ?? 'Peserta Magang';

        return redirect()
            ->route('admin.magang.jadwal.index', $magang->id)
            ->with('success', "Penugasan jadwal {$modaLabel} untuk {$magangNama} berhasil disimpan ({$count} hari).");
    }

    /**
     * Hapus / batalkan penugasan jadwal kerja pada tanggal tertentu.
     */
    public function destroy(JadwalKerjaKaryawan $jadwal): RedirectResponse
    {
        $userId = $jadwal->user_id;
        $tanggalFormatted = $jadwal->tanggal ? $jadwal->tanggal->format('d/m/Y') : 'terpilih';
        $jadwal->delete();

        return redirect()
            ->route('admin.magang.jadwal.index', $userId)
            ->with('success', "Penugasan jadwal tanggal {$tanggalFormatted} berhasil dihapus.");
    }
}
