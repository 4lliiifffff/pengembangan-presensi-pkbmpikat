<?php

namespace App\Http\Controllers\Tutor;

use App\Exports\JadwalSesiExport;
use App\Exports\JadwalSesiTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tutor\Concerns\ResolvesTutor;
use App\Imports\JadwalSesiImport;
use App\Models\Jadwal;
use App\Models\JadwalKerja;
use App\Models\JadwalRutin;
use App\Models\JadwalSesi;
use App\Models\KategoriTutorial;
use App\Models\Kelas;
use App\Models\LokasiPresensi;
use App\Models\Siswa;
use App\Services\JadwalRutinService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class JadwalSesiController extends Controller
{
    use ResolvesTutor;

    public function __construct(
        protected WebPushService $webPushService,
        protected JadwalRutinService $jadwalRutinService
    ) {}

    /**
     * Tampilkan kalender dan daftar sesi rencana / sesi pengganti tutor.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Data profil tutor belum terhubung.');
        }

        $tz = 'Asia/Jakarta';
        $today = Carbon::now($tz)->toDateString();
        $selectedDate = Carbon::parse($request->get('tanggal', $today))->startOfDay();

        $startOfMonth = $selectedDate->copy()->startOfMonth();
        $endOfMonth = $selectedDate->copy()->endOfMonth();

        $monthDays = collect();
        for ($date = $startOfMonth->copy(); $date->lte($endOfMonth); $date->addDay()) {
            $monthDays->push($date->copy());
        }

        // Sesi belajar tutor pada tanggal terpilih
        $sesiHariIni = JadwalSesi::with(['siswa', 'kategoriTutorial', 'presensi', 'lokasiPresensi'])
            ->where('tutor_id', $tutor->id)
            ->whereDate('tanggal_rencana', $selectedDate)
            ->orderBy('jam_masuk_rencana')
            ->get();

        // Riwayat sesi mendatang dan sesi pengganti
        $upcomingSesi = JadwalSesi::with(['siswa', 'kategoriTutorial', 'lokasiPresensi'])
            ->where('tutor_id', $tutor->id)
            ->where('status', 'terjadwal')
            ->whereDate('tanggal_rencana', '>=', $today)
            ->orderBy('tanggal_rencana')
            ->orderBy('jam_masuk_rencana')
            ->limit(10)
            ->get();

        // Hitung sesi per hari dalam bulan terpilih
        $monthCounts = JadwalSesi::where('tutor_id', $tutor->id)
            ->whereBetween('tanggal_rencana', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->get()
            ->groupBy(fn ($item) => $item->tanggal_rencana->format('Y-m-d'))
            ->map->count();

        // Master Pola Rutin Mingguan milik Tutor ini
        $jadwalRutins = JadwalRutin::with(['siswa', 'kategoriTutorial', 'lokasiPresensi'])
            ->where('tutor_id', $tutor->id)
            ->withCount('jadwalSesis')
            ->orderBy('hari')
            ->orderBy('jam_masuk')
            ->get();

        // INTEGRASI: Agenda & Pengumuman Resmi PKBM pada tanggal terpilih
        $agendasHariIni = Jadwal::with('lokasiPresensi')
            ->whereDate('tanggal', $selectedDate)
            ->orderBy('tanggal')
            ->orderBy('created_at')
            ->get();

        // INTEGRASI: Hitung total agenda PKBM per hari dalam 1 bulan
        $agendaMonthCounts = Jadwal::whereBetween('tanggal', [
            $startOfMonth->toDateString(),
            $endOfMonth->toDateString(),
        ])
            ->get()
            ->groupBy(function ($item) {
                return is_object($item->tanggal)
                    ? $item->tanggal->format('Y-m-d')
                    : substr((string) $item->tanggal, 0, 10);
            })
            ->map->count();

        $totalAgendaCount = Jadwal::whereBetween('tanggal', [
            $startOfMonth->toDateString(),
            $endOfMonth->toDateString(),
        ])->count();

        $todaySesiCount = JadwalSesi::where('tutor_id', $tutor->id)
            ->whereDate('tanggal_rencana', $today)
            ->count();

        $siswas = Siswa::with(['relKelas.jenjangPaket', 'tutor'])
            ->where('tutor_id', $tutor->id)
            ->where(function ($q) {
                $q->where('status_murid', 'aktif')
                    ->orWhereNull('status_murid');
            })
            ->orderBy('kelas_id')
            ->orderBy('nama_murid')
            ->get();
        $murids = $siswas;
        $tutorKelasIds = $siswas->pluck('kelas_id')->filter()->unique();
        $kelasList = Kelas::whereIn('id', $tutorKelasIds)->with('jenjangPaket')->orderBy('nama_kelas')->get();
        $kategoriTutorials = KategoriTutorial::active()->orderBy('urutan')->get();
        $lokasiPresensis = LokasiPresensi::active()->orderBy('nama_lokasi')->get();

        return view('tutor.jadwal.index', compact(
            'tutor',
            'sesiHariIni',
            'todaySesiCount',
            'upcomingSesi',
            'jadwalRutins',
            'agendasHariIni',
            'agendaMonthCounts',
            'totalAgendaCount',
            'today',
            'selectedDate',
            'monthDays',
            'monthCounts',
            'siswas',
            'murids',
            'kelasList',
            'kategoriTutorials',
            'lokasiPresensis'
        ));
    }

    /**
     * Simpan jadwal baru: mendukung Pola Rutin Mingguan atau Sesi Tunggal / Pengganti.
     */
    public function store(Request $request): RedirectResponse
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Data profil tutor belum terhubung.');
        }

        // Normalisasi murid terpilih (bisa multi-select siswa_ids[] atau single siswa_id)
        $siswaIds = $request->input('siswa_ids');
        if (empty($siswaIds) && $request->filled('siswa_id')) {
            $siswaIds = [$request->input('siswa_id')];
        }
        if (! is_array($siswaIds)) {
            $siswaIds = $siswaIds ? [$siswaIds] : [];
        }
        $siswaIds = array_values(array_filter(array_unique(array_map('intval', $siswaIds))));
        $request->merge(['siswa_ids' => $siswaIds]);

        if (! empty($siswaIds)) {
            $unassignedMuridCount = Siswa::whereIn('id', $siswaIds)
                ->where(function ($q) use ($tutor) {
                    $q->whereNull('tutor_id')->orWhere('tutor_id', '!=', $tutor->id);
                })
                ->count();
            if ($unassignedMuridCount > 0) {
                return back()->withInput()->withErrors([
                    'siswa_ids' => 'Anda hanya dapat menjadwalkan murid bimbingan yang Anda ampu.',
                ]);
            }
        }

        // Sanitasi input awal: 'custom' atau kosong dijadikan null
        $rawKategori = $request->input('kategori_tutorial_id');
        if ($rawKategori === 'custom' || $rawKategori === '' || $rawKategori === '0') {
            $request->merge(['kategori_tutorial_id' => null]);
        }

        // Validasi keseragaman rombel (kelas_id) dan jenjang paket saat memilih > 1 murid
        if (count($siswaIds) > 1) {
            $selectedSiswaList = Siswa::with('relKelas.jenjangPaket')->whereIn('id', $siswaIds)->get();
            $selectedKategori = $request->filled('kategori_tutorial_id')
                ? KategoriTutorial::find($request->input('kategori_tutorial_id'))
                : null;
            $isKategoriGabungan = (bool) ($selectedKategori?->is_gabungan ?? false);
            $isFlatPertemuan = (bool) ($selectedKategori?->is_flat_pertemuan ?? false);

            // 1. Larang lintas jenjang paket (wajib 1 jenjang paket yang sama, termasuk layanan Flat Pertemuan)
            $uniqueJenjangs = $selectedSiswaList->map(fn ($s) => $s->jenjang_paket)->unique();
            if ($uniqueJenjangs->count() > 1) {
                $paketLabels = $selectedSiswaList->map(fn ($s) => $s->jenjang_paket_label)->unique()->implode(' dan ');

                return back()->withInput()->withErrors([
                    'siswa_ids' => "Pembuatan jadwal bersamaan tidak boleh menggabungkan murid lintas jenjang paket ({$paketLabels}). Pilih murid dalam jenjang paket yang sama.",
                ]);
            }

            // 2. Ketat per Rombel (kelas_id): wajib 1 rombel yang sama kecuali memilih Kategori SK Gabungan / Flat Pertemuan
            $uniqueKelasIds = $selectedSiswaList->map(fn ($s) => (string) ($s->kelas_id ?? 'tanpa_kelas'))->unique();
            if (! $isKategoriGabungan && ! $isFlatPertemuan && $uniqueKelasIds->count() > 1) {
                $rombelLabels = $selectedSiswaList
                    ->map(fn ($s) => $s->relKelas?->nama_kelas ?? ($s->nama_kelas_lengkap ?? 'Tanpa Rombel'))
                    ->unique()
                    ->implode(', ');

                return back()->withInput()->withErrors([
                    'siswa_ids' => "Pembuatan jadwal hanya dapat dilakukan untuk murid dalam 1 rombel/kelas yang sama (ditemukan perbedaan rombel: {$rombelLabels}). Pilih murid dari rombel yang sama atau gunakan Kategori SK Sesi Gabungan.",
                ]);
            }
        }

        // Sanitasi format jam: potong H:i:s menjadi H:i jika ada detik dari browser
        $jamFields = ['jam_masuk', 'jam_pulang', 'jam_masuk_rencana', 'jam_pulang_rencana'];
        $normalizedTimes = [];
        foreach ($jamFields as $field) {
            if ($request->filled($field)) {
                $timeVal = trim((string) $request->input($field));
                $normalizedTimes[$field] = strlen($timeVal) > 5 ? substr($timeVal, 0, 5) : $timeVal;
            }
        }
        if (! empty($normalizedTimes)) {
            $request->merge($normalizedTimes);
        }

        $isRecurring = $request->boolean('is_recurring');

        if ($isRecurring) {
            // ── Opsi A: Jadwal Rutin Berulang Mingguan ──
            $validated = $request->validate([
                'siswa_ids' => ['required', 'array', 'min:1'],
                'siswa_ids.*' => ['required', 'integer', 'exists:murid,id'],
                'kategori_tutorial_id' => ['nullable', 'exists:kategori_tutorial,id'],
                'lokasi_presensi_id' => ['nullable', 'exists:lokasi_presensi,id'],
                'hari' => ['required', 'string', 'in:senin,selasa,rabu,kamis,jumat,sabtu,minggu'],
                'jam_masuk' => ['required', 'date_format:H:i'],
                'jam_pulang' => ['required', 'date_format:H:i', 'after:jam_masuk'],
                'durasi_jam' => ['nullable', 'numeric', 'min:0.5', 'max:24'],
                'berlaku_mulai' => ['nullable', 'date'],
                'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
                'keterangan' => ['nullable', 'string', 'max:1000'],
                'auto_generate' => ['nullable', 'boolean'],
            ], [
                'siswa_ids.required' => 'Pilih minimal satu murid bimbingan / rombel.',
                'siswa_ids.min' => 'Pilih minimal satu murid bimbingan / rombel.',
                'hari.required' => 'Hari belajar mingguan wajib dipilih.',
                'jam_masuk.required' => 'Jam mulai belajar wajib diisi.',
                'jam_pulang.required' => 'Jam selesai belajar wajib diisi.',
                'jam_pulang.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
                'berlaku_sampai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            ]);

            // Hitung durasi jam aktual dari selisih jam
            $t1 = Carbon::createFromFormat('H:i', $validated['jam_masuk']);
            $t2 = Carbon::createFromFormat('H:i', $validated['jam_pulang']);
            $diffMenit = $t1->diffInMinutes($t2);
            $durasiHitung = round($diffMenit / 60, 2);

            // Cek kesesuaian dengan SK resmi
            $katSk = null;
            if (! empty($validated['kategori_tutorial_id'])) {
                $katSk = KategoriTutorial::find($validated['kategori_tutorial_id']);
            }

            if ($katSk && abs((float) $katSk->durasi_jam - $durasiHitung) < 0.05) {
                $validated['durasi_jam'] = (float) $katSk->durasi_jam;
                $validated['kategori_tutorial_id'] = $katSk->id;
            } elseif ($rawKategori !== 'custom' && ($katCocok = KategoriTutorial::active()->where('durasi_jam', $durasiHitung)->first())) {
                $validated['durasi_jam'] = (float) $katCocok->durasi_jam;
                $validated['kategori_tutorial_id'] = $katCocok->id;
            } else {
                // Durasi di luar SK atau custom
                $validated['durasi_jam'] = $durasiHitung;
                $validated['kategori_tutorial_id'] = null;
                if ($rawKategori !== 'custom') {
                    $tagKhusus = "[Jadwal Khusus: Durasi {$durasiHitung} Jam di luar SK]";
                    $validated['keterangan'] = ! empty($validated['keterangan'])
                        ? $tagKhusus.' '.$validated['keterangan']
                        : $tagKhusus;
                }
            }

            $jadwalKerja = JadwalKerja::active()
                ->where('jenis_shift', 'kbm')
                ->when(! empty($validated['kategori_tutorial_id']), fn ($q) => $q->where('kategori_tutorial_id', $validated['kategori_tutorial_id']))
                ->first();

            $totalCreatedSesi = 0;
            $totalMurid = count($validated['siswa_ids']);
            $hariLabel = JadwalRutin::HARI_LABELS[$validated['hari']] ?? ucfirst($validated['hari']);

            foreach ($validated['siswa_ids'] as $sid) {
                $itemData = $validated;
                unset($itemData['siswa_ids']);
                $itemData['siswa_id'] = $sid;
                $itemData['murid_id'] = $sid;
                $itemData['jadwal_kerja_id'] = $jadwalKerja?->id;

                $result = $this->jadwalRutinService->createRutinFromTutor($itemData, $tutor->id);
                $totalCreatedSesi += $result['generated']['created'] ?? 0;

                // Web Push Notifikasi ke Siswa
                try {
                    $siswa = Siswa::with('user')->find($sid);
                    if ($siswa?->user) {
                        $this->webPushService->sendToUser($siswa->user, [
                            'title' => '📅 Jadwal Belajar Mingguan Ditetapkan',
                            'body' => "Tutor {$tutor->nama_lengkap} telah menetapkan jadwal KBM rutin setiap hari {$hariLabel} pukul {$validated['jam_masuk']} - {$validated['jam_pulang']} WIB.",
                            'url' => route('siswa.jadwal'),
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Gagal kirim webpush jadwal rutin ke siswa {$sid}: ".$e->getMessage());
                }
            }

            return redirect()->back()->with('success', "Jadwal rutin mingguan berhasil disimpan untuk {$totalMurid} murid dan total {$totalCreatedSesi} sesi kalender telah digenerate.");
        }

        // ── Opsi B: Sesi Tunggal / Sesi Pengganti Sekali ──
        $validated = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1'],
            'siswa_ids.*' => ['required', 'integer', 'exists:murid,id'],
            'kategori_tutorial_id' => ['nullable', 'exists:kategori_tutorial,id'],
            'lokasi_presensi_id' => ['nullable', 'exists:lokasi_presensi,id'],
            'tanggal_rencana' => ['required', 'date'],
            'jam_masuk_rencana' => ['required', 'date_format:H:i'],
            'jam_pulang_rencana' => ['required', 'date_format:H:i', 'after:jam_masuk_rencana'],
            'durasi_jam' => ['nullable', 'numeric', 'min:0.5', 'max:24'],
            'jenis_sesi' => ['required', 'string', 'in:reguler,pengganti,tambahan'],
            'tanggal_asli' => ['nullable', 'date'],
            'alasan_penggantian' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'siswa_ids.required' => 'Pilih minimal satu murid bimbingan / rombel.',
            'siswa_ids.min' => 'Pilih minimal satu murid bimbingan / rombel.',
            'tanggal_rencana.required' => 'Tanggal rencana sesi wajib diisi.',
            'jam_masuk_rencana.required' => 'Jam mulai belajar wajib diisi.',
            'jam_pulang_rencana.required' => 'Jam selesai belajar wajib diisi.',
            'jam_pulang_rencana.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ]);

        // Hitung durasi jam aktual dari selisih jam
        $t1 = Carbon::createFromFormat('H:i', $validated['jam_masuk_rencana']);
        $t2 = Carbon::createFromFormat('H:i', $validated['jam_pulang_rencana']);
        $diffMenit = $t1->diffInMinutes($t2);
        $durasiHitung = round($diffMenit / 60, 2);

        // Cek kesesuaian dengan SK resmi
        $katSk = null;
        if (! empty($validated['kategori_tutorial_id'])) {
            $katSk = KategoriTutorial::find($validated['kategori_tutorial_id']);
        }

        if ($katSk && abs((float) $katSk->durasi_jam - $durasiHitung) < 0.05) {
            $validated['durasi_jam'] = (float) $katSk->durasi_jam;
            $validated['kategori_tutorial_id'] = $katSk->id;
        } elseif ($rawKategori !== 'custom' && ($katCocok = KategoriTutorial::active()->where('durasi_jam', $durasiHitung)->first())) {
            $validated['durasi_jam'] = (float) $katCocok->durasi_jam;
            $validated['kategori_tutorial_id'] = $katCocok->id;
        } else {
            // Durasi di luar SK atau custom
            $validated['durasi_jam'] = $durasiHitung;
            $validated['kategori_tutorial_id'] = null;
            if ($rawKategori !== 'custom') {
                $tagKhusus = "[Jadwal Khusus: Durasi {$durasiHitung} Jam di luar SK]";
                $validated['catatan'] = ! empty($validated['catatan'])
                    ? $tagKhusus.' '.$validated['catatan']
                    : $tagKhusus;
            }
        }

        $jadwalKerja = JadwalKerja::active()
            ->where('jenis_shift', 'kbm')
            ->when(! empty($validated['kategori_tutorial_id']), fn ($q) => $q->where('kategori_tutorial_id', $validated['kategori_tutorial_id']))
            ->first();

        $totalMurid = count($validated['siswa_ids']);
        $katNama = ($katSk ?? ($katCocok ?? null))?->nama_kategori ?? 'Tutorial KBM';
        $tglFormatted = Carbon::parse($validated['tanggal_rencana'])->translatedFormat('d F Y');
        $jamMulai = substr((string) $validated['jam_masuk_rencana'], 0, 5);

        foreach ($validated['siswa_ids'] as $sid) {
            $itemData = $validated;
            unset($itemData['siswa_ids']);
            $itemData['siswa_id'] = $sid;
            $itemData['murid_id'] = $sid;
            $itemData['tutor_id'] = $tutor->id;
            $itemData['jadwal_kerja_id'] = $jadwalKerja?->id;
            $itemData['jam_masuk_rencana'] = strlen($itemData['jam_masuk_rencana']) === 5 ? $itemData['jam_masuk_rencana'].':00' : $itemData['jam_masuk_rencana'];
            $itemData['jam_pulang_rencana'] = strlen($itemData['jam_pulang_rencana']) === 5 ? $itemData['jam_pulang_rencana'].':00' : $itemData['jam_pulang_rencana'];
            $itemData['status'] = 'terjadwal';
            $itemData['status_kehadiran_siswa'] = 'belum_presensi';

            $sesi = JadwalSesi::create($itemData);

            // Web Push Notifikasi ke Siswa
            try {
                $siswa = Siswa::with('user')->find($sid);
                if ($siswa?->user) {
                    $this->webPushService->sendToUser($siswa->user, [
                        'title' => '📅 Jadwal Belajar Baru Terdaftar',
                        'body' => "Tutor {$tutor->nama_lengkap} telah menjadwalkan sesi belajar {$katNama} untuk Anda pada {$tglFormatted} pukul {$jamMulai} WIB.",
                        'url' => route('siswa.jadwal', ['tanggal' => $validated['tanggal_rencana']]),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim webpush jadwal baru ke siswa {$sid}: ".$e->getMessage());
            }
        }

        return redirect()->back()->with('success', "Jadwal sesi mengajar berhasil disimpan untuk {$totalMurid} murid.");
    }

    /**
     * Reschedule sesi mengajar (Opsi 2: Sesi lama dibatalkan dengan riwayat alasan, sesi pengganti dibuat).
     */
    public function reschedule(Request $request, JadwalSesi $jadwalSesi): RedirectResponse
    {
        $tutor = $this->resolveTutor();
        if (! $tutor || $jadwalSesi->tutor_id !== $tutor->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk me-reschedule sesi ini.');
        }

        if ($jadwalSesi->status === 'selesai' || $jadwalSesi->presensi_id) {
            return redirect()->back()->with('warning', 'Sesi yang sudah selesai presensi tidak dapat di-reschedule.');
        }

        $validated = $request->validate([
            'tanggal_baru' => ['required', 'date'],
            'jam_masuk_baru' => ['required', 'date_format:H:i'],
            'jam_pulang_baru' => ['required', 'date_format:H:i', 'after:jam_masuk_baru'],
            'lokasi_presensi_id' => ['nullable', 'exists:lokasi_presensi,id'],
            'alasan_penggantian' => ['required', 'string', 'max:1000'],
        ], [
            'tanggal_baru.required' => 'Tanggal baru hasil reschedule wajib diisi.',
            'jam_masuk_baru.required' => 'Jam mulai belajar baru wajib diisi.',
            'jam_pulang_baru.required' => 'Jam selesai belajar baru wajib diisi.',
            'jam_pulang_baru.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'alasan_penggantian.required' => 'Alasan reschedule / pemindahan jadwal wajib diisi.',
        ]);

        $newSesi = $this->jadwalRutinService->rescheduleSesi(
            $jadwalSesi,
            $validated['tanggal_baru'],
            $validated['jam_masuk_baru'],
            $validated['jam_pulang_baru'],
            $validated['alasan_penggantian'],
            null,
            $validated['lokasi_presensi_id'] ?? null
        );

        // Web Push Notifikasi ke Siswa
        try {
            $siswa = Siswa::with('user')->find($jadwalSesi->siswa_id);
            if ($siswa?->user) {
                $isSameDay = Carbon::parse($jadwalSesi->tanggal_rencana)->toDateString() === Carbon::parse($validated['tanggal_baru'])->toDateString();
                $tglFormatted = Carbon::parse($validated['tanggal_baru'])->translatedFormat('d F Y');
                $jamMulai = substr((string) $validated['jam_masuk_baru'], 0, 5);

                $pushBody = $isSameDay
                    ? "Jam sesi KBM Anda bersama Tutor {$tutor->nama_lengkap} hari ini telah diperbarui menjadi pukul {$jamMulai} WIB. Alasan: {$validated['alasan_penggantian']}."
                    : "Sesi KBM Anda bersama Tutor {$tutor->nama_lengkap} telah dipindahkan ke tanggal {$tglFormatted} pukul {$jamMulai} WIB. Alasan: {$validated['alasan_penggantian']}.";

                $this->webPushService->sendToUser($siswa->user, [
                    'title' => '🔄 Sesi Belajar Direschedule',
                    'body' => $pushBody,
                    'url' => route('siswa.jadwal', ['tanggal' => $validated['tanggal_baru']]),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim webpush reschedule ke siswa: '.$e->getMessage());
        }

        $isSameDay = Carbon::parse($jadwalSesi->tanggal_rencana)->toDateString() === Carbon::parse($validated['tanggal_baru'])->toDateString();
        $successMsg = $isSameDay
            ? 'Jadwal sesi berhasil diperbarui ke jam baru pada hari yang sama.'
            : 'Sesi berhasil di-reschedule. Sesi lama telah dibatalkan dengan riwayat alasan, dan sesi pengganti baru telah tercatat.';

        return redirect()->back()->with('success', $successMsg);
    }

    /**
     * Perbarui jadwal sesi langsung (misal pergeseran jam pada hari yang sama).
     */
    public function update(Request $request, JadwalSesi $jadwalSesi): RedirectResponse
    {
        $tutor = $this->resolveTutor();
        if (! $tutor || $jadwalSesi->tutor_id !== $tutor->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah sesi ini.');
        }

        if ($jadwalSesi->status === 'selesai' || $jadwalSesi->presensi_id) {
            return redirect()->back()->with('warning', 'Sesi yang sudah selesai presensi tidak dapat diubah.');
        }

        $validated = $request->validate([
            'siswa_id' => [
                'required',
                'exists:murid,id',
                function (string $attribute, mixed $value, \Closure $fail) use ($tutor): void {
                    $murid = Siswa::find($value);
                    if (! $murid || (int) $murid->tutor_id !== (int) $tutor->id) {
                        $fail('Anda hanya dapat menjadwalkan murid bimbingan yang Anda ampu.');
                    }
                },
            ],
            'kategori_tutorial_id' => ['nullable', 'exists:kategori_tutorial,id'],
            'lokasi_presensi_id' => ['nullable', 'exists:lokasi_presensi,id'],
            'tanggal_rencana' => ['required', 'date'],
            'jam_masuk_rencana' => ['required', 'date_format:H:i'],
            'jam_pulang_rencana' => ['required', 'date_format:H:i', 'after:jam_masuk_rencana'],
            'durasi_jam' => ['nullable', 'numeric', 'min:0.5', 'max:24'],
            'jenis_sesi' => ['required', 'string', 'in:reguler,pengganti,tambahan'],
            'tanggal_asli' => ['nullable', 'date'],
            'alasan_penggantian' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['kategori_tutorial_id'])) {
            $kat = KategoriTutorial::find($validated['kategori_tutorial_id']);
            if ($kat) {
                $validated['durasi_jam'] = (float) $kat->durasi_jam;
            }
        }

        $jadwalSesi->update($validated);

        // Web Push Notifikasi ke Siswa jika ada perubahan
        try {
            $siswa = Siswa::with('user')->find($validated['siswa_id']);
            if ($siswa?->user) {
                $katNama = isset($kat) && $kat ? $kat->nama_kategori : 'Tutorial KBM';
                $tglFormatted = Carbon::parse($validated['tanggal_rencana'])->translatedFormat('d F Y');
                $jamMulai = substr((string) $validated['jam_masuk_rencana'], 0, 5);

                $this->webPushService->sendToUser($siswa->user, [
                    'title' => '📅 Pembaruan Jadwal Belajar',
                    'body' => "Sesi belajar {$katNama} bersama Tutor {$tutor->nama_lengkap} telah diperbarui ke tanggal {$tglFormatted} pukul {$jamMulai} WIB.",
                    'url' => route('siswa.jadwal', ['tanggal' => $validated['tanggal_rencana']]),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim webpush update jadwal ke siswa: '.$e->getMessage());
        }

        return redirect()->back()->with('success', 'Jadwal sesi berhasil diperbarui.');
    }

    /**
     * Batalkan / hapus jadwal sesi tunggal.
     */
    public function destroy(JadwalSesi $jadwalSesi): RedirectResponse
    {
        $tutor = $this->resolveTutor();
        if (! $tutor || $jadwalSesi->tutor_id !== $tutor->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus sesi ini.');
        }

        if ($jadwalSesi->status === 'selesai' || $jadwalSesi->presensi_id) {
            return redirect()->back()->with('warning', 'Sesi yang sudah selesai presensi tidak dapat dihapus.');
        }

        $jadwalSesi->delete();

        return redirect()->back()->with('success', 'Jadwal sesi berhasil dihapus.');
    }

    /**
     * Toggle status aktif master jadwal rutin mingguan milik tutor.
     */
    public function toggleStatusRutin(JadwalRutin $jadwalRutin): RedirectResponse
    {
        $tutor = $this->resolveTutor();
        if (! $tutor || $jadwalRutin->tutor_id !== $tutor->id) {
            abort(403, 'Akses ditolak.');
        }

        $newStatus = ! $jadwalRutin->is_active;
        $jadwalRutin->update(['is_active' => $newStatus]);

        if (! $newStatus) {
            $this->jadwalRutinService->cleanupFutureSessions($jadwalRutin);
        } else {
            $this->jadwalRutinService->syncSingleRutinToHorizon($jadwalRutin);
        }

        $statusText = $jadwalRutin->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()->with('success', "Master jadwal rutin siswa berhasil {$statusText}.");
    }

    /**
     * Hapus master jadwal rutin mingguan milik tutor.
     */
    public function destroyRutin(JadwalRutin $jadwalRutin): RedirectResponse
    {
        $tutor = $this->resolveTutor();
        if (! $tutor || $jadwalRutin->tutor_id !== $tutor->id) {
            abort(403, 'Akses ditolak.');
        }

        $this->jadwalRutinService->cleanupFutureSessions($jadwalRutin);
        $jadwalRutin->delete();

        return redirect()->back()->with('success', 'Master jadwal rutin mingguan berhasil dihapus.');
    }

    /**
     * Import jadwal sesi mengajar tutor dari berkas Excel.
     */
    public function importExcel(Request $request): RedirectResponse
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Data profil tutor belum terhubung.');
        }

        $request->validate([
            'file_excel' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file_excel.required' => 'Pilih berkas Excel terlebih dahulu.',
            'file_excel.mimes' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'file_excel.max' => 'Ukuran berkas maksimal adalah 5 MB.',
        ]);

        $import = new JadwalSesiImport($tutor->id);

        try {
            Excel::import($import, $request->file('file_excel'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('warning', 'Gagal memproses berkas Excel: '.$e->getMessage());
        }

        $msg = "Import selesai! {$import->importedCount} sesi berhasil ditambahkan";
        if ($import->updatedCount > 0) {
            $msg .= ", {$import->updatedCount} sesi diperbarui";
        }
        if ($import->skippedCount > 0) {
            $msg .= ", {$import->skippedCount} baris dilewati";
        }
        $msg .= '.';

        if (! empty($import->importErrors)) {
            $previewErrors = array_slice($import->importErrors, 0, 3);
            $msg .= ' Catatan: '.implode('; ', $previewErrors);
            if (count($import->importErrors) > 3) {
                $msg .= ' (dan '.(count($import->importErrors) - 3).' catatan lainnya)';
            }
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Unduh berkas template Excel jadwal sesi mengajar tutor.
     */
    public function downloadTemplate()
    {
        return Excel::download(new JadwalSesiTemplateExport, 'template_jadwal_sesi_tutor.xlsx');
    }

    /**
     * Ekspor jadwal sesi mengajar tutor ke berkas Excel.
     */
    public function exportExcel(Request $request)
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Data profil tutor belum terhubung.');
        }

        $selectedDate = Carbon::parse($request->get('tanggal', Carbon::now('Asia/Jakarta')->toDateString()));
        $bulan = (int) $selectedDate->format('m');
        $tahun = (int) $selectedDate->format('Y');

        $filename = 'jadwal_sesi_'.strtolower(str_replace(' ', '_', $tutor->nama_lengkap)).'_'.$selectedDate->format('Y_m').'.xlsx';

        return Excel::download(new JadwalSesiExport($tutor->id, $bulan, $tahun), $filename);
    }
}
