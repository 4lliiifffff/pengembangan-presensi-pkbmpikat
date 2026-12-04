<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tutor\Concerns\ResolvesTutor;
use App\Models\JadwalSesi;
use App\Models\KategoriTutorial;
use App\Models\LokasiPresensi;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Services\GeofencingService;
use App\Services\PayrollService;
use App\Services\ShiftPresensiService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * PresensiFotoController - Controller Absensi Berbasis Foto untuk Tutor
 *
 * Controller ini mengelola fitur inti dari sistem presensi: proses Clock In (absen masuk)
 * dan Clock Out (absen pulang) yang dilengkapi dengan verifikasi foto sebagai bukti kehadiran.
 *
 * ALUR PRESENSI:
 *   1. Tutor memilih siswa yang akan diajar
 *   2. Tutor mengambil foto → klik "Absen Masuk" (Clock In)
 *   3. Sistem mencatat jam_mulai dan menyimpan foto_mulai
 *   4. Minimal 1 jam kemudian, tutor mengambil foto → klik "Absen Pulang" (Clock Out)
 *   5. Sistem mencatat jam_selesai dan menyimpan foto_selesai
 *   6. Sesi dianggap selesai → status = 'hadir'
 *
 * ATURAN BISNIS (Business Rules):
 *   - Presensi pulang HARUS berjarak minimal 1 jam setelah presensi masuk
 *   - Satu tutor bisa mengajar beberapa siswa dalam satu hari (multi-sesi)
 *   - Tidak bisa absen pulang sebelum absen masuk
 *   - Tidak bisa membuat sesi baru untuk siswa yang sama jika sesi sebelumnya belum selesai
 *
 * SIDANG FAQ:
 *   Q: Mengapa harus ada jeda minimal 1 jam untuk absen pulang?
 *   A: Untuk memastikan tutor benar-benar mengajar setidaknya 1 jam, bukan sekadar
 *      melakukan clock-in dan clock-out dalam waktu singkat. Ini adalah aturan bisnis
 *      yang ditetapkan oleh lembaga untuk menjamin kualitas mengajar.
 *
 *   Q: Mengapa foto disimpan menggunakan Storage::disk('public')?
 *   A: Menggunakan Storage facade adalah standar Laravel agar file tersimpan di storage/app/public/
 *      dan dapat diakses melalui symlink public/storage, serta memudahkan migrasi ke S3/Cloud Storage.
 *
 *   Q: Bagaimana sistem mencegah kecurangan (fraud) dalam presensi?
 *   A: Sistem memerlukan:
 *      1. Foto sebagai bukti fisik kehadiran di lokasi
 *      2. Data lokasi (GPS) yang dicatat bersama foto
 *      3. Jeda waktu minimal 1 jam antara masuk dan pulang
 *      4. Timestamp otomatis dari server (tidak bisa dimanipulasi dari client)
 */
class PresensiFotoController extends Controller
{
    // Trait untuk mendapatkan data tutor yang sedang login
    use ResolvesTutor;

    public function __construct(protected WebPushService $webPushService) {}

    /**
     * Menampilkan halaman form presensi foto untuk tutor.
     *
     * Halaman ini menampilkan:
     *  - Form untuk memilih siswa dan mengambil foto
     *  - Sesi yang sedang berjalan (jika ada)
     *  - Riwayat sesi yang sudah selesai hari ini
     *
     * @return View|RedirectResponse
     */
    public function index(Request $request, ShiftPresensiService $shiftService)
    {
        // Ambil data tutor yang sedang login melalui Trait ResolvesTutor
        $tutor = $this->resolveTutor();

        // Jika tutor belum terhubung ke akun user, redirect ke dashboard dengan peringatan
        // (Ini terjadi jika admin belum menghubungkan profil tutor ke akun login)
        if (! $tutor) {
            return redirect()
                ->route('tutor.dashboard')
                ->with('warning', 'Data tutor belum terhubung ke akun ini. Hubungkan tutor ke user terlebih dahulu.');
        }

        // Gunakan timezone WIB (Asia/Jakarta) untuk konsistensi waktu Indonesia
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Ambil semua murid yang diajar oleh tutor ini (tutor_id == login tutor id)
        $siswas = Siswa::where('tutor_id', $tutor->id)->orderBy('nama_murid')->get();
        $murids = $siswas;

        // Cek apakah kolom tutor_id ada di tabel presensis (backward compatibility)
        // Sistem lama mungkin tidak memiliki kolom ini
        $hasPresensiTutorId = Schema::hasColumn((new Presensi)->getTable(), 'tutor_id');

        // Query presensi hari ini milik tutor ini
        $presensiQuery = Presensi::query()->whereDate('tgl_presensi', $today);
        if ($hasPresensiTutorId) {
            // Filter berdasarkan tutor_id jika kolom sudah ada
            $presensiQuery->where('tutor_id', $tutor->id);
        }

        // Ambil semua presensi hari ini (diurutkan terbaru di atas)
        $allPresensiToday = $presensiQuery->with(['murid', 'siswa', 'jadwalSesi'])->orderByDesc('id')->get();

        // Untuk dropdown: ambil record terbaru per murid (untuk menampilkan status murid)
        // groupBy murid_id / siswa_id → map ke item pertama (terbaru) di setiap grup
        $presensiToday = $allPresensiToday->groupBy(fn ($item) => $item->murid_id ?? $item->siswa_id)->map(fn ($items) => $items->first());

        $activeSessions = $allPresensiToday->filter(fn ($p) => $p->foto_mulai && ! $p->foto_selesai)->values();
        $globalActiveSesi = $activeSessions->first();

        // Hitung kelayakan absen pulang sesi aktif dengan Model Hibrida Cerdas
        $checkOutEligibility = $globalActiveSesi
            ? $shiftService->calculateCheckOutEligibility($globalActiveSesi)
            : null;

        // Ambil semua sesi yang sudah selesai hari ini (untuk ditampilkan sebagai riwayat)
        $completedSessions = $allPresensiToday->filter(fn ($p) => $p->foto_mulai && $p->foto_selesai)->values();

        // Ambil data master Kategori & Tarif SK yang aktif untuk dropdown presensi
        $kategoriTutorials = KategoriTutorial::active()->orderBy('urutan')->orderBy('nama_kategori')->get();
        $lokasiPresensis = LokasiPresensi::active()->orderBy('nama_lokasi')->get();

        // Ambil jadwal sesi rencana / sesi pengganti tutor untuk hari ini (lengkap dengan lokasi dan master rutin)
        $scheduledSessionsToday = JadwalSesi::with(['murid.relKelas', 'siswa.relKelas', 'kategoriTutorial', 'lokasiPresensi', 'jadwalRutin.lokasiPresensi'])
            ->where('tutor_id', $tutor->id)
            ->whereDate('tanggal_rencana', $today)
            ->where('status', 'terjadwal')
            ->orderBy('jam_masuk_rencana')
            ->get();

        // Kelompokkan sesi terjadwal yang berlangsung pada slot waktu & kategori yang sama (Multi-Murid dalam 1 Sesi Jadwal)
        $scheduledSessionGroups = $scheduledSessionsToday
            ->groupBy(function (JadwalSesi $s) {
                $lokId = $s->lokasi_presensi_id ?? $s->jadwalRutin?->lokasi_presensi_id ?? '0';

                return implode('|', [
                    substr((string) $s->jam_masuk_rencana, 0, 5),
                    substr((string) $s->jam_pulang_rencana, 0, 5),
                    (string) ($s->kategori_tutorial_id ?? '0'),
                    (string) $lokId,
                    (string) ($s->jenis_sesi ?? 'reguler'),
                ]);
            })
            ->map(function ($items) {
                /** @var JadwalSesi $first */
                $first = $items->first();
                $siswaIds = $items->map(fn ($s) => (int) ($s->murid_id ?? $s->siswa_id))->filter()->unique()->values()->all();
                $namaMuridList = $items->map(function ($s) {
                    $m = $s->murid ?? $s->siswa;

                    return $m->nama_murid ?? ($m->nama_siswa ?? 'Murid');
                })->unique()->values();

                return (object) [
                    'id' => $first->id,
                    'sesi_ids' => $items->pluck('id')->values()->all(),
                    'siswa_id' => $first->siswa_id,
                    'siswa_ids' => $siswaIds,
                    'jumlah_murid' => count($siswaIds),
                    'nama_murid_display' => $namaMuridList->count() > 1
                        ? $namaMuridList->implode(', ').' ('.$namaMuridList->count().' Murid)'
                        : ($namaMuridList->first() ?? 'Murid'),
                    'nama_murid_items' => $namaMuridList->all(),
                    'jenis_sesi' => $first->jenis_sesi,
                    'jenis_label' => $first->jenis_label,
                    'jam_masuk_formatted' => $first->jam_masuk_formatted,
                    'jam_pulang_formatted' => $first->jam_pulang_formatted,
                    'durasi_jam' => $first->durasi_jam,
                    'lokasiPresensi' => $first->lokasiPresensi ?? $first->jadwalRutin?->lokasiPresensi,
                    'kategori_tutorial_id' => $first->kategori_tutorial_id,
                    'kategoriTutorial' => $first->kategoriTutorial,
                    'first_model' => $first,
                ];
            })
            ->values();

        // Resolusi sesi terjadwal spesifik (jika ada parameter jadwal_sesi_id atau sesi_id dari halaman jadwal)
        $selectedSesiId = $request->query('jadwal_sesi_id') ?? $request->query('sesi_id');
        $selectedJadwalSesi = null;
        $selectedSessionGroup = null;
        if ($selectedSesiId) {
            $selectedSessionGroup = $scheduledSessionGroups->first(fn ($grp) => in_array((int) $selectedSesiId, $grp->sesi_ids, true));
            $selectedJadwalSesi = $selectedSessionGroup?->first_model
                ?? $scheduledSessionsToday->firstWhere('id', (int) $selectedSesiId)
                ?? JadwalSesi::with(['murid.relKelas', 'siswa.relKelas', 'kategoriTutorial', 'lokasiPresensi', 'jadwalRutin.lokasiPresensi'])
                    ->where('tutor_id', $tutor->id)
                    ->find($selectedSesiId);
        }
        if (! $selectedJadwalSesi && $scheduledSessionGroups->isNotEmpty()) {
            $selectedSessionGroup = $scheduledSessionGroups->first();
            $selectedJadwalSesi = $selectedSessionGroup->first_model;
        }
        $selectedScheduledSiswaIds = $selectedSessionGroup
            ? $selectedSessionGroup->siswa_ids
            : ($selectedJadwalSesi ? [(int) ($selectedJadwalSesi->murid_id ?? $selectedJadwalSesi->siswa_id)] : []);

        // Evaluasi jadwal presensi tutor berdasarkan sesi KBM riil (atau sesi mandiri jika tanpa jadwal)
        $shiftEval = $shiftService->evaluateCheckIn(Carbon::now('Asia/Jakarta'), null, null, $selectedJadwalSesi, auth()->user());

        // Tentukan target titik lokasi: prioritas sesi aktif (jika sedang clock-out) -> sesi terjadwal terpilih -> default null
        $targetLokasi = $globalActiveSesi?->lokasiPresensi
            ?? $selectedJadwalSesi?->lokasiPresensi
            ?? $selectedJadwalSesi?->jadwalRutin?->lokasiPresensi
            ?? null;

        // Cek apakah ada sesi lampau (sebelum hari ini) yang belum melakukan presensi pulang & belum disetujui (unclosed past session)
        $approvedLupaDates = $hasPresensiTutorId
            ? PengajuanLupaLapor::where('tutor_id', $tutor->id)->where('status', 'disetujui')->pluck('tanggal')->toArray()
            : [];

        $unclosedPastSessionQuery = Presensi::with(['murid', 'siswa'])
            ->whereDate('tgl_presensi', '<', $today)
            ->where(function ($q) {
                $q->whereNotNull('foto_mulai')->orWhereNotNull('jam_mulai');
            })
            ->whereNull('jam_selesai')
            ->whereNull('foto_selesai')
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['izin', 'sakit', 'alpha']);
            })
            ->whereNotIn('tgl_presensi', $approvedLupaDates);
        if ($hasPresensiTutorId) {
            $unclosedPastSessionQuery->where('tutor_id', $tutor->id);
        }
        $unclosedPastSession = $unclosedPastSessionQuery->orderByDesc('tgl_presensi')->orderByDesc('id')->first();

        // Kirim semua data ke view
        return view('tutor.presensi_foto', [
            'tutor' => $tutor,
            'today' => $today,
            'siswas' => $siswas,
            'murids' => $murids,
            'kategoriTutorials' => $kategoriTutorials, // Master tarif SK aktif untuk searchable dropdown
            'lokasiPresensis' => $lokasiPresensis,     // Daftar titik lokasi aktif yang dapat dipilih
            'targetLokasi' => $targetLokasi,           // Titik lokasi spesifik dari jadwal atau sesi aktif
            'selectedJadwalSesi' => $selectedJadwalSesi, // Sesi terjadwal yang sedang dipilih untuk presensi
            'selectedSessionGroup' => $selectedSessionGroup, // Kelompok sesi terjadwal multi-murid yang aktif
            'selectedScheduledSiswaIds' => $selectedScheduledSiswaIds, // Daftar ID murid dalam sesi terjadwal aktif
            'presensiToday' => $presensiToday,       // Status presensi per siswa (untuk badge dropdown)
            'globalActiveSesi' => $globalActiveSesi,   // Sesi yang masih berjalan pertama (null jika tidak ada)
            'checkOutEligibility' => $checkOutEligibility, // Status & countdown kelayakan pulang model hibrida
            'activeSessions' => $activeSessions,     // Semua sesi yang masih berjalan
            'completedSessions' => $completedSessions,  // Daftar sesi selesai hari ini (riwayat)
            'shiftEval' => $shiftEval,
            'scheduledSessionsToday' => $scheduledSessionsToday,
            'scheduledSessionGroups' => $scheduledSessionGroups,
            'unclosedPastSession' => $unclosedPastSession,
        ]);
    }

    /**
     * Memproses pengiriman form presensi (absen masuk atau absen pulang).
     *
     * Method ini menangani dua mode dalam satu endpoint:
     *  - mode 'mulai'   : Clock In (absen masuk) - buat record presensi baru
     *  - mode 'selesai' : Clock Out (absen pulang) - update record yang sudah ada
     *
     * VALIDASI INPUT:
     *  - siswa_id : Wajib, harus berupa angka integer
     *  - mode     : Wajib, hanya boleh 'mulai' atau 'selesai'
     *  - foto     : Wajib, harus berupa gambar, maks 5MB
     *  - lokasi   : Opsional, string GPS atau nama lokasi
     *
     * @param  Request  $request  Data form presensi
     * @return RedirectResponse
     */
    public function store(Request $request, GeofencingService $geofencingService, PayrollService $payrollService, ShiftPresensiService $shiftService)
    {
        // Verifikasi tutor yang sedang login
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()
                ->route('tutor.dashboard')
                ->with('warning', 'Data tutor belum terhubung ke akun ini.');
        }

        $validated = $request->validate([
            'siswa_id' => ['required', 'array', 'min:1'],
            'siswa_id.*' => ['integer', 'distinct', 'exists:murid,id'],
            'mode' => ['required', Rule::in(['mulai', 'selesai'])], // Mode: clock-in atau clock-out
            'jadwal_sesi_id' => ['nullable', 'exists:jadwal_sesi,id'],
            'lokasi_presensi_id' => ['nullable', 'exists:lokasi_presensi,id'],
            'kategori_tutorial_id' => ['required_if:mode,mulai', 'nullable', 'exists:kategori_tutorial,id'],
            'moda_pembelajaran' => ['required_if:mode,mulai', 'nullable', Rule::in(['sekolah', 'kunjungan_rumah', 'online'])],
            'durasi_pilihan' => ['nullable', 'numeric', 'min:0.5', 'max:12'],
            'is_gabungan' => ['nullable', 'boolean'],
            'link_daring' => ['nullable', 'string', 'max:255'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // Foto wajib, maks 5MB (5120KB)
            'lokasi' => ['nullable', 'string', 'max:255'],        // Lokasi GPS opsional
            'lokasi_akurasi' => ['nullable', 'numeric', 'min:0'],
            'is_mock_location' => ['nullable', 'boolean'],
        ], [
            'kategori_tutorial_id.required_if' => 'Kategori / Jenis Layanan SK wajib dipilih sebelum presensi masuk.',
            'moda_pembelajaran.required_if' => 'Tempat Belajar wajib dipilih sebelum presensi masuk.',
        ]);

        // Deduplikasi array siswa_id guna mencegah duplikasi baris presensi (dan penggandaan honor payroll)
        $validated['siswa_id'] = array_values(array_unique(array_map('intval', $validated['siswa_id'])));

        // Validasi kepemilikan murid: tolak jika murid sudah ditugaskan ke tutor lain
        $foreignMuridExists = Siswa::whereIn('id', $validated['siswa_id'])
            ->whereNotNull('tutor_id')
            ->where('tutor_id', '!=', $tutor->id)
            ->exists();

        if ($foreignMuridExists) {
            return redirect()->back()->withInput()
                ->withErrors(['siswa_id' => 'Anda tidak memiliki otorisasi untuk mencatat presensi murid milik tutor lain.']);
        }

        // Validasi Anti Fake GPS & Integrity Sinyal GPS
        $isMocked = (bool) ($validated['is_mock_location'] ?? false);
        $accuracy = isset($validated['lokasi_akurasi']) ? (float) $validated['lokasi_akurasi'] : null;

        $gpsIntegrity = $geofencingService->validateGpsIntegrity($validated['lokasi'] ?? null, $accuracy, $isMocked);
        if (! $gpsIntegrity['is_valid']) {
            return back()->with('warning', $gpsIntegrity['message']);
        }

        // Gunakan waktu Jakarta untuk semua perhitungan waktu
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        // Path direktori penyimpanan foto: presensi/{tutor_id}/{tanggal}/
        $dir = 'presensi/'.$tutor->id.'/'.$today;
        $hasPresensiTutorId = Schema::hasColumn((new Presensi)->getTable(), 'tutor_id');

        // ─────────────────────────────────────────────
        //  MODE: MULAI (Clock In / Absen Masuk)
        // ─────────────────────────────────────────────
        if ($validated['mode'] === 'mulai') {
            $jadwalSesi = null;
            if (! empty($validated['jadwal_sesi_id'])) {
                $jadwalSesi = JadwalSesi::where('tutor_id', $tutor->id)->find($validated['jadwal_sesi_id']);
            }
            if (! $jadwalSesi) {
                $jadwalSesi = JadwalSesi::where('tutor_id', $tutor->id)
                    ->whereIn('murid_id', $validated['siswa_id'])
                    ->whereDate('tanggal_rencana', $today)
                    ->where('status', 'terjadwal')
                    ->first();
            }

            // Validasi Geofencing jika moda sekolah berdasarkan titik yang dipilih atau titik sesi KBM terjadwal
            $moda = $validated['moda_pembelajaran'] ?? 'sekolah';
            $resolvedLokasiId = isset($validated['lokasi_presensi_id']) && $validated['lokasi_presensi_id']
                ? (int) $validated['lokasi_presensi_id']
                : ($jadwalSesi?->lokasi_presensi_id ?? $jadwalSesi?->jadwalRutin?->lokasi_presensi_id ?? null);

            if ($moda === 'sekolah') {
                $geofenceCheck = $geofencingService->checkSelectedLokasiRadius($validated['lokasi'] ?? null, $resolvedLokasiId);
                if (! $geofenceCheck['is_valid']) {
                    return back()->with('warning', $geofenceCheck['message']);
                }
            }

            // Validasi: tidak boleh membuat sesi baru jika sesi lama belum selesai
            foreach ($validated['siswa_id'] as $sId) {
                $presensiLookup = Presensi::query()
                    ->where('murid_id', $sId)
                    ->whereDate('tgl_presensi', $today);
                if ($hasPresensiTutorId) {
                    $presensiLookup->where('tutor_id', $tutor->id);
                }
                $presensi = $presensiLookup->orderByDesc('id')->first();

                if ($presensi && ! $presensi->foto_selesai) {
                    return back()->with('warning', 'Presensi masuk masih berjalan untuk salah satu murid terpilih. Silahkan absen pulang dulu.');
                }
            }

            $explicitKategoriId = ! empty($validated['kategori_tutorial_id'])
                ? (int) $validated['kategori_tutorial_id']
                : ($jadwalSesi?->kategori_tutorial_id ?? null);
            $explicitKategori = $explicitKategoriId ? KategoriTutorial::find($explicitKategoriId) : null;
            $isExplicitFlatPertemuan = (bool) ($explicitKategori?->is_flat_pertemuan ?? false);

            // Validasi ketat sinkronisasi Tempat Belajar, Kategori / Jenis Layanan SK, Lama Pertemuan, dan Sesi Gabungan
            $rawDurasiSubmitted = isset($validated['durasi_pilihan']) ? (float) $validated['durasi_pilihan'] : null;
            $hasExplicitGabungan = $request->has('is_gabungan');
            $submittedGabungan = $request->boolean('is_gabungan');

            if ($explicitKategori) {
                $jenisLayanan = strtolower((string) $explicitKategori->jenis_layanan);

                if ($jenisLayanan === 'dl' && $moda !== 'online') {
                    $msg = "Kategori layanan \"{$explicitKategori->nama_kategori}\" adalah Distance Learning (DL) yang wajib menggunakan Tempat Belajar Online (Daring).";

                    return back()->withInput()->with('warning', $msg)->withErrors(['moda_pembelajaran' => $msg]);
                }

                if ($jenisLayanan === 'komunitas' && $moda === 'online') {
                    $msg = "Kategori layanan \"{$explicitKategori->nama_kategori}\" adalah Tutorial Komunitas (Tatap Muka) dan tidak dapat digabungkan dengan Tempat Belajar Online (Daring).";

                    return back()->withInput()->with('warning', $msg)->withErrors(['moda_pembelajaran' => $msg]);
                }

                if ($rawDurasiSubmitted !== null && (float) $explicitKategori->durasi_jam > 0 && abs($rawDurasiSubmitted - (float) $explicitKategori->durasi_jam) > 0.05) {
                    $msg = "Lama Pertemuan ({$rawDurasiSubmitted} Jam) tidak sinkron dengan durasi Kategori SK terpilih ({$explicitKategori->durasi_jam} Jam).";

                    return back()->withInput()->with('warning', $msg)->withErrors(['durasi_pilihan' => $msg]);
                }

                if (($isExplicitFlatPertemuan || $jenisLayanan === 'dl') && $submittedGabungan) {
                    $msg = "Kategori layanan \"{$explicitKategori->nama_kategori}\" tidak mendukung opsi Sesi Gabungan Beberapa Kelas.";

                    return back()->withInput()->with('warning', $msg)->withErrors(['is_gabungan' => $msg]);
                }

                if ($jenisLayanan === 'komunitas' && ! $isExplicitFlatPertemuan && $hasExplicitGabungan && $submittedGabungan !== (bool) $explicitKategori->is_gabungan) {
                    $msg = "Status Sesi Gabungan Beberapa Kelas tidak sesuai dengan ketentuan rombel pada Kategori SK \"{$explicitKategori->nama_kategori}\".";

                    return back()->withInput()->with('warning', $msg)->withErrors(['is_gabungan' => $msg]);
                }
            } else {
                if ($moda === 'online') {
                    if ($rawDurasiSubmitted !== null && abs($rawDurasiSubmitted - 1.5) > 0.05) {
                        $msg = 'Pembelajaran Online / Distance Learning (DL) pada mode Otomatis wajib menggunakan Lama Pertemuan 1,5 Jam.';

                        return back()->withInput()->with('warning', $msg)->withErrors(['durasi_pilihan' => $msg]);
                    }

                    if ($submittedGabungan) {
                        $msg = 'Pembelajaran Online / Distance Learning (DL) tidak mendukung opsi Sesi Gabungan Beberapa Kelas.';

                        return back()->withInput()->with('warning', $msg)->withErrors(['is_gabungan' => $msg]);
                    }
                } elseif ($rawDurasiSubmitted !== null && abs($rawDurasiSubmitted - 2.0) > 0.05 && abs($rawDurasiSubmitted - 3.0) > 0.05) {
                    $msg = 'Pembelajaran tatap muka (Tutorial Komunitas) pada mode Otomatis hanya mendukung Lama Pertemuan 2 Jam atau 3 Jam.';

                    return back()->withInput()->with('warning', $msg)->withErrors(['durasi_pilihan' => $msg]);
                }
            }

            $shiftEval = $shiftService->evaluateCheckIn($now, null, null, $jadwalSesi, auth()->user());

            // Upload foto masuk ke storage disk 'public' dengan nama file aman tanpa karakter user
            $file = $request->file('foto');
            $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
            $filename = 'masuk_'.time().'_'.substr(md5(uniqid((string) $tutor->id, true)), 0, 8).'.'.$ext;
            $path = Storage::disk('public')->putFileAs($dir, $file, $filename);
            $waktuServer = $now->format('H:i:s');

            $durasiPilihan = ($explicitKategori && (float) $explicitKategori->durasi_jam > 0)
                ? (float) $explicitKategori->durasi_jam
                : (float) ($rawDurasiSubmitted ?? ($moda === 'online' ? 1.5 : 2.0));
            $isGabungan = ($moda === 'online' || $isExplicitFlatPertemuan) ? false : ($explicitKategori && $explicitKategori->jenis_layanan === 'komunitas' ? (bool) $explicitKategori->is_gabungan : $submittedGabungan);

            // Validasi Keseragaman Jenjang Paket (1 jenjang yang sama untuk multi-murid, termasuk Flat Pertemuan) & Deteksi Otomatis Sesi Gabungan Komunitas (Multi-Rombel)
            if (count($validated['siswa_id']) > 1) {
                $selectedSiswaList = Siswa::with('relKelas')->whereIn('id', $validated['siswa_id'])->get();
                $uniqueJenjangs = $selectedSiswaList->map(fn ($s) => $s->jenjang_paket)->unique();
                if ($uniqueJenjangs->count() > 1) {
                    $paketLabels = $selectedSiswaList->map(fn ($s) => $s->jenjang_paket_label)->unique()->implode(' dan ');

                    return back()->with('warning', "Presensi bersamaan hanya dapat dilakukan untuk murid dalam jenjang paket yang sama (tidak boleh lintas paket). Ditemukan murid dari jenjang yang berbeda: {$paketLabels}.");
                }

                // Auto-detect Multi-Rombel (Gabungan Komunitas) untuk moda tatap muka (kecuali layanan Flat Pertemuan)
                if ($moda !== 'online' && ! $isExplicitFlatPertemuan) {
                    $uniqueKelasCount = $selectedSiswaList->pluck('kelas_id')->filter()->unique()->count();
                    if ($uniqueKelasCount > 1) {
                        $isGabungan = true;
                    } elseif ($uniqueKelasCount === 1) {
                        $isGabungan = false;
                    }
                }
            }

            $kodePertemuan = 'PRT-'.$tutor->id.'-'.$now->format('YmdHis').'-'.substr(md5(uniqid((string) $tutor->id, true)), 0, 6);

            // Ambil jadwal sesi per murid terpilih pada hari ini agar setiap murid terhubung ke jadwal sesinya masing-masing
            $scheduledByMurid = JadwalSesi::with('kategoriTutorial')
                ->where('tutor_id', $tutor->id)
                ->whereIn('murid_id', $validated['siswa_id'])
                ->whereDate('tanggal_rencana', $today)
                ->where('status', 'terjadwal')
                ->get()
                ->keyBy(fn (JadwalSesi $s) => (int) ($s->murid_id ?? $s->siswa_id));

            // Buat record presensi baru untuk tiap siswa dalam transaksi database
            try {
                DB::transaction(function () use (
                    $validated,
                    $scheduledByMurid,
                    $jadwalSesi,
                    $payrollService,
                    $moda,
                    $durasiPilihan,
                    $isGabungan,
                    $explicitKategori,
                    $hasPresensiTutorId,
                    $tutor,
                    $resolvedLokasiId,
                    $kodePertemuan,
                    $today,
                    $waktuServer,
                    $path,
                    $accuracy,
                    $isMocked,
                    $shiftEval
                ): void {
                    foreach ($validated['siswa_id'] as $sId) {
                        // Re-verification idempotency di dalam transaksi (row lock) untuk menutup
                        // celah race condition deduplikasi pre-check: dua request paralel tidak lagi
                        // dapat membuat dua baris presensi aktif untuk murid yang sama di hari yang sama.
                        $activeDuplicate = Presensi::query()
                            ->where('murid_id', $sId)
                            ->whereDate('tgl_presensi', $today)
                            ->when($hasPresensiTutorId, fn ($q) => $q->where('tutor_id', $tutor->id))
                            ->whereNotNull('foto_mulai')
                            ->whereNull('foto_selesai')
                            ->lockForUpdate()
                            ->first();
                        if ($activeDuplicate) {
                            // Batalkan seluruh transaksi (rollback otomatis) agar tidak ada baris parsial tersimpan.
                            throw new \RuntimeException('duplicate_active_session');
                        }

                        $siswa = Siswa::find($sId);
                        /** @var JadwalSesi|null $muridJadwalSesi */
                        $muridJadwalSesi = $scheduledByMurid->get((int) $sId) ?? $jadwalSesi;

                        $honorInfo = $payrollService->resolveHonorSesi(
                            $moda,
                            $durasiPilihan,
                            $siswa,
                            $isGabungan,
                            $explicitKategori?->id
                        );

                        // Jika sesi terikat jadwal sesi terjadwal yang memiliki kategori tutorial khusus, warisi kategori tersebut
                        if (! $explicitKategori && $muridJadwalSesi && $muridJadwalSesi->kategori_tutorial_id && $muridJadwalSesi->kategoriTutorial) {
                            $honorInfo['kategori_tutorial_id'] = $muridJadwalSesi->kategori_tutorial_id;
                            $honorInfo['nominal_honor'] = (float) $muridJadwalSesi->kategoriTutorial->nominal_honor;
                            $honorInfo['is_flat_pertemuan'] = (bool) $muridJadwalSesi->kategoriTutorial->is_flat_pertemuan;
                        }

                        $presensi = new Presensi;
                        if ($hasPresensiTutorId) {
                            $presensi->tutor_id = $tutor->id;
                        }
                        $presensi->siswa_id = (int) $sId;
                        $presensi->lokasi_presensi_id = $resolvedLokasiId;
                        $presensi->moda_pembelajaran = $moda;
                        $presensi->link_daring = $validated['link_daring'] ?? null;
                        $presensi->durasi_pilihan = $durasiPilihan;
                        $presensi->kategori_tutorial_id = $honorInfo['kategori_tutorial_id'];
                        $presensi->nominal_honor_snapshot = $honorInfo['nominal_honor'];
                        $presensi->is_flat_pertemuan_snapshot = $honorInfo['is_flat_pertemuan'] ?? false;
                        $presensi->kode_pertemuan = $kodePertemuan;
                        $presensi->tgl_presensi = $today;
                        $presensi->jam_mulai = $waktuServer;
                        $presensi->foto_mulai = $path;
                        $presensi->lokasi_mulai = $validated['lokasi'] ?? null;
                        $presensi->lokasi_akurasi = $accuracy;
                        $presensi->is_mocked = $isMocked;
                        $presensi->status = 'hadir';
                        $presensi->shift_nama = $shiftEval['shift_nama'];
                        $presensi->status_kehadiran = $shiftEval['status_kehadiran'];
                        $presensi->menit_keterlambatan = $shiftEval['menit_keterlambatan'];
                        $presensi->jadwal_kerja_id = $shiftEval['jadwal_kerja_id'];
                        $presensi->jadwal_sesi_id = $muridJadwalSesi?->id ?? $shiftEval['jadwal_sesi_id'];
                        $presensi->save();

                        if ($muridJadwalSesi && (int) ($muridJadwalSesi->murid_id ?? $muridJadwalSesi->siswa_id) === (int) $sId) {
                            $muridJadwalSesi->update([
                                'status' => 'berlangsung',
                                'presensi_id' => $presensi->id,
                            ]);
                        } elseif ($jadwalSesi && count($validated['siswa_id']) === 1) {
                            $jadwalSesi->update([
                                'status' => 'berlangsung',
                                'presensi_id' => $presensi->id,
                            ]);
                        }
                    }
                });
            } catch (\RuntimeException $e) {
                if ($e->getMessage() !== 'duplicate_active_session') {
                    throw $e;
                }

                return back()
                    ->with('warning', 'Presensi masuk masih berjalan untuk salah satu murid terpilih. Silahkan absen pulang dulu.');
            }

            // Kirim konfirmasi Web Push Notification ke Tutor
            $user = Auth::user();
            if ($user) {
                $this->webPushService->sendToUser($user, [
                    'title' => '📸 Presensi Masuk Berhasil',
                    'body' => 'Presensi masuk sesi mengajar berhasil dicatat pada pukul '.$waktuServer.'. '.$shiftEval['pesan'],
                    'url' => route('tutor.presensi'),
                ]);
            }

            return redirect()
                ->route('tutor.dashboard')
                ->with('success', 'Presensi masuk berhasil disimpan. '.$shiftEval['pesan']);
        }

        // ─────────────────────────────────────────────
        //  MODE: SELESAI (Clock Out / Absen Pulang)
        // ─────────────────────────────────────────────

        $presensisToUpdate = [];

        foreach ($validated['siswa_id'] as $sId) {
            $presensiLookup = Presensi::query()
                ->where('murid_id', $sId)
                ->whereDate('tgl_presensi', $today);
            if ($hasPresensiTutorId) {
                $presensiLookup->where('tutor_id', $tutor->id);
            }
            $presensi = $presensiLookup->orderByDesc('id')->first();

            // Validasi: tidak bisa clock-out jika belum pernah clock-in
            if (! $presensi || ! $presensi->foto_mulai) {
                return back()->with('warning', 'Presensi pulang harus setelah presensi masuk.');
            }

            // Validasi: tidak bisa clock-out dua kali untuk sesi yang sama
            if ($presensi->foto_selesai) {
                return back()->with('warning', 'Presensi pulang sesi terakhir sudah tercatat.');
            }

            // Validasi Geofencing jika moda sekolah berdasarkan titik yang dipilih / titik awal sesi
            if (($presensi->moda_pembelajaran ?? 'sekolah') === 'sekolah') {
                $targetLokasiId = isset($validated['lokasi_presensi_id']) ? (int) $validated['lokasi_presensi_id'] : $presensi->lokasi_presensi_id;
                $geofenceCheck = $geofencingService->checkSelectedLokasiRadius($validated['lokasi'] ?? null, $targetLokasiId);
                if (! $geofenceCheck['is_valid']) {
                    return back()->with('warning', $geofenceCheck['message']);
                }
            }

            // Validasi kelayakan presensi pulang menggunakan Model Hibrida Cerdas (Opsi 3)
            $checkOutEval = $shiftService->calculateCheckOutEligibility($presensi, $now);
            if (! $checkOutEval['bisa_pulang']) {
                return back()->with('warning', $checkOutEval['pesan']);
            }

            // Validasi durasi maksimal: jika sudah lebih dari 2 jam, tetap izinkan tapi catat
            // (tidak ada blokir - hanya pastikan tetap bisa absen pulang)

            $presensisToUpdate[] = $presensi;
        }

        // Jika semua validasi lulus, baru proses upload foto dan update data
        $file = $request->file('foto');
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'keluar_'.time().'_'.substr(md5(uniqid((string) $tutor->id, true)), 0, 8).'.'.$ext;
        $path = Storage::disk('public')->putFileAs($dir, $file, $filename);
        $waktuServer = $now->format('H:i:s');

        DB::transaction(function () use ($presensisToUpdate, $waktuServer, $path, $validated, $accuracy, $isMocked): void {
            foreach ($presensisToUpdate as $presensi) {
                // Kunci baris & re-verifikasi idempotency: dua request clock-out paralel
                // hanya yang pertama yang benar-benar menulis (yang kedua dilewati).
                $locked = Presensi::query()->lockForUpdate()->find($presensi->id);
                if (! $locked || $locked->foto_selesai) {
                    continue;
                }
                $presensi = $locked;

                $presensi->jam_selesai = $waktuServer;
                $presensi->foto_selesai = $path;
                $presensi->lokasi_selesai = $validated['lokasi'] ?? null;
                $presensi->lokasi_akurasi = $accuracy;
                $presensi->is_mocked = $isMocked;
                $presensi->save();

                if ($presensi->jadwal_sesi_id) {
                    JadwalSesi::where('id', $presensi->jadwal_sesi_id)->update(['status' => 'selesai']);
                } else {
                    JadwalSesi::where('presensi_id', $presensi->id)->update(['status' => 'selesai']);
                }
            }
        });

        // Kirim konfirmasi Web Push Notification ke Tutor
        $user = Auth::user();
        if ($user) {
            $this->webPushService->sendToUser($user, [
                'title' => '📸 Presensi Pulang Berhasil',
                'body' => 'Presensi pulang sesi mengajar berhasil dicatat pada pukul '.$waktuServer.'. Terima kasih atas dedikasi Anda!',
                'url' => route('tutor.riwayat'),
            ]);
        }

        return redirect()
            ->route('tutor.dashboard')
            ->with('success', 'Presensi pulang berhasil disimpan.');
    }
}
