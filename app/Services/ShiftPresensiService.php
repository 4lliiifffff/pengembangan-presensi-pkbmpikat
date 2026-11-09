<?php

namespace App\Services;

use App\Models\JadwalKerja;
use App\Models\JadwalKerjaKaryawan;
use App\Models\JadwalSesi;
use App\Models\PengaturanPresensi;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use Carbon\Carbon;
use Throwable;

class ShiftPresensiService
{
    /**
     * Ambil kebijakan toleransi waktu presensi terpusat dari database / config.
     *
     * @return array{
     *     earliest_minutes: int,
     *     tolerance_minutes: int,
     *     early_checkout_minutes: int,
     *     min_duration_minutes: int,
     *     strict_schedule_gating: bool,
     *     has_db_record: bool
     * }
     */
    public function getPolicySettings(): array
    {
        return PengaturanPresensi::getSettings();
    }

    /**
     * Ambil semua data shift yang aktif dari database (dengan fallback ke config jika DB kosong/belum migrate).
     *
     * @return array<string, array{
     *     id: string|int,
     *     jadwal_kerja_id: int|null,
     *     nama: string,
     *     jam_masuk: string,
     *     jam_pulang: string,
     *     durasi_jam: float,
     *     earliest_minutes: int,
     *     tolerance_minutes: int,
     *     kategori_tutorial_id: int|null
     * }>
     */
    public function getShifts(): array
    {
        try {
            $policy = $this->getPolicySettings();
            $dbShifts = JadwalKerja::with('kategoriTutorial')
                ->active()
                ->orderBy('urutan')
                ->orderBy('jam_masuk')
                ->get();

            if ($dbShifts->isNotEmpty()) {
                $result = [];
                foreach ($dbShifts as $s) {
                    $key = (string) ($s->kode_shift ?: $s->id);
                    $shiftData = [
                        'id' => $key,
                        'jadwal_kerja_id' => $s->id,
                        'nama' => $s->nama_shift,
                        'jam_masuk' => substr((string) $s->jam_masuk, 0, 5),
                        'jam_pulang' => substr((string) $s->jam_pulang, 0, 5),
                        'durasi_jam' => (float) $s->durasi_jam,
                        'earliest_minutes' => $policy['has_db_record']
                            ? $policy['earliest_minutes']
                            : (int) ($s->earliest_minutes ?? $policy['earliest_minutes']),
                        'tolerance_minutes' => $policy['has_db_record']
                            ? $policy['tolerance_minutes']
                            : (int) ($s->tolerance_minutes ?? $policy['tolerance_minutes']),
                        'kategori_tutorial_id' => $s->kategori_tutorial_id,
                    ];
                    $result[$key] = $shiftData;
                    if (! isset($result[(string) $s->id])) {
                        $result[(string) $s->id] = $shiftData;
                    }
                }

                return $result;
            }
        } catch (Throwable) {
            // Abaikan kegagalan query tabel jika belum ada
        }

        return [];
    }

    /**
     * Ambil data shift berdasarkan key id atau kode shift.
     *
     * @return array{
     *     id: string|int,
     *     jadwal_kerja_id: int|null,
     *     nama: string,
     *     jam_masuk: string,
     *     jam_pulang: string,
     *     durasi_jam: float,
     *     earliest_minutes: int,
     *     tolerance_minutes: int,
     *     kategori_tutorial_id: int|null
     * }|null
     */
    public function getShiftByKey(?string $key): ?array
    {
        if (! $key) {
            return null;
        }

        $shifts = $this->getShifts();

        if (isset($shifts[$key])) {
            return $shifts[$key];
        }

        foreach ($shifts as $s) {
            if ((string) ($s['jadwal_kerja_id'] ?? '') === (string) $key || (string) ($s['id'] ?? '') === (string) $key) {
                return $s;
            }
        }

        // Fallback jika ada template di config untuk key tersebut (misal untuk testing)
        if (config()->has("presensi_sk.shifts.{$key}")) {
            $cfg = config("presensi_sk.shifts.{$key}");
            $policy = $this->getPolicySettings();

            return [
                'id' => $key,
                'jadwal_kerja_id' => null,
                'nama' => $cfg['nama'] ?? ucfirst($key),
                'jam_masuk' => $cfg['jam_masuk'] ?? '08:00',
                'jam_pulang' => $cfg['jam_pulang'] ?? '16:00',
                'durasi_jam' => (float) ($cfg['durasi_jam'] ?? 8.00),
                'earliest_minutes' => $policy['has_db_record']
                    ? $policy['earliest_minutes']
                    : (int) ($cfg['earliest_minutes'] ?? $policy['earliest_minutes']),
                'tolerance_minutes' => $policy['has_db_record']
                    ? $policy['tolerance_minutes']
                    : (int) ($cfg['tolerance_minutes'] ?? $policy['tolerance_minutes']),
                'kategori_tutorial_id' => null,
            ];
        }

        return null;
    }

    /**
     * Deteksi shift yang paling sesuai berdasarkan waktu saat ini atau kategori tutorial.
     *
     * @return array{
     *     id: string|int,
     *     jadwal_kerja_id: int|null,
     *     nama: string,
     *     jam_masuk: string,
     *     jam_pulang: string,
     *     durasi_jam: float,
     *     earliest_minutes: int,
     *     tolerance_minutes: int,
     *     kategori_tutorial_id: int|null
     * }|null
     */
    public function detectShift(?Carbon $time = null, ?string $preferredKey = null, ?int $kategoriTutorialId = null): ?array
    {
        $shifts = $this->getShifts();

        // 1. Cek preferred key / kode shift / ID dari DB
        if ($preferredKey) {
            $matched = $this->getShiftByKey($preferredKey);
            if ($matched) {
                return $matched;
            }
        }

        // 2. Cek apakah ada shift yang terhubung dengan Kategori Tutorial SK tertentu
        if ($kategoriTutorialId) {
            foreach ($shifts as $s) {
                if (($s['kategori_tutorial_id'] ?? null) == $kategoriTutorialId) {
                    return $s;
                }
            }
        }

        // 3. Jika ada shift aktif di database, pilih berdasarkan waktu
        if (! empty($shifts)) {
            $now = $time ?? Carbon::now('Asia/Jakarta');
            $currentTimeStr = $now->format('H:i:s');

            if ($currentTimeStr >= '12:00:00' && isset($shifts['siang'])) {
                return $shifts['siang'];
            }

            $defaultKey = config('presensi_sk.default_shift', 'pagi');

            return $shifts[$defaultKey] ?? reset($shifts);
        }

        // 4. Jika preferred key spesifik dipanggil (misal di automated test)
        if ($preferredKey) {
            return $this->getShiftByKey($preferredKey);
        }

        return null;
    }

    /**
     * Evaluasi waktu check-in presensi masuk berdasarkan aturan SK atau Jadwal Sesi Rencana.
     *
     * @param  Carbon|null  $time  Waktu presensi
     * @param  string|null  $shiftKey  Key shift (opsional)
     * @param  int|null  $kategoriTutorialId  ID Kategori Tutorial SK (opsional)
     * @param  JadwalSesi|null  $jadwalSesi  Objek Jadwal Sesi Belajar / Pengganti (opsional)
     * @param  mixed  $user  Objek User atau role string (opsional)
     * @return array{
     *     shift_id: string|int,
     *     jadwal_kerja_id: int|null,
     *     jadwal_sesi_id: int|null,
     *     shift_nama: string,
     *     durasi_jam: float,
     *     jam_masuk_target: string,
     *     jam_pulang_target: string,
     *     batas_awal: string,
     *     batas_toleransi: string,
     *     status_kehadiran: string,
     *     menit_keterlambatan: int,
     *     pesan: string,
     *     is_terlambat: bool,
     *     has_shift: bool
     * }
     */
    public function evaluateCheckIn(
        ?Carbon $time = null,
        ?string $shiftKey = null,
        ?int $kategoriTutorialId = null,
        ?JadwalSesi $jadwalSesi = null,
        mixed $user = null
    ): array {
        $now = $time ? $time->copy()->setTimezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $todayDate = $now->toDateString();
        $userRole = is_object($user) ? ($user->role ?? null) : (is_string($user) ? $user : null);

        // 1. KASUS SESI KBM TERJADWAL (TUTOR)
        if ($jadwalSesi) {
            $policy = $this->getPolicySettings();
            $shiftId = 'sesi_'.$jadwalSesi->id;
            $jadwalKerjaId = $jadwalSesi->jadwal_kerja_id;
            $jadwalSesiId = $jadwalSesi->id;
            $muridNama = $jadwalSesi->murid?->nama_murid ?? $jadwalSesi->siswa?->nama_murid ?? $jadwalSesi->siswa?->nama_siswa;
            $shiftNama = $jadwalSesi->jenis_label.($muridNama ? ' - '.$muridNama : '');
            $durasiJam = (float) $jadwalSesi->durasi_jam;
            $jamMasuk = $jadwalSesi->jam_masuk_formatted;
            $jamPulang = $jadwalSesi->jam_pulang_formatted;

            $earliestMinutes = $policy['has_db_record']
                ? $policy['earliest_minutes']
                : (int) ($jadwalSesi->jadwalKerja->earliest_minutes ?? $policy['earliest_minutes']);
            $toleranceMinutes = $policy['has_db_record']
                ? $policy['tolerance_minutes']
                : (int) ($jadwalSesi->jadwalKerja->tolerance_minutes ?? $policy['tolerance_minutes']);

            $targetMasuk = Carbon::parse($todayDate.' '.$jamMasuk.':00', 'Asia/Jakarta');
            $batasAwal = $targetMasuk->copy()->subMinutes($earliestMinutes);
            $batasToleransi = $targetMasuk->copy()->addMinutes($toleranceMinutes);

            $menitKeterlambatan = 0;
            $statusKehadiran = 'tepat_waktu';
            $isTerlambat = false;
            $pesan = "Presensi masuk tepat waktu ({$shiftNama} {$jamMasuk} WIB).";

            if ($now->lt($batasAwal)) {
                $statusKehadiran = 'lebih_awal';
                $pesan = "Presensi masuk lebih awal dari jadwal {$shiftNama} ({$jamMasuk} WIB).";
            } elseif ($now->gt($batasToleransi)) {
                $statusKehadiran = 'terlambat';
                $isTerlambat = true;
                $menitKeterlambatan = (int) $targetMasuk->diffInMinutes($now, false);
                if ($menitKeterlambatan < 0) {
                    $menitKeterlambatan = 0;
                }
                $pesan = "Presensi masuk tercatat terlambat {$menitKeterlambatan} menit dari jadwal {$shiftNama} ({$jamMasuk} WIB).";
            }

            return [
                'shift_id' => $shiftId,
                'jadwal_kerja_id' => $jadwalKerjaId,
                'jadwal_sesi_id' => $jadwalSesiId,
                'shift_nama' => $shiftNama,
                'durasi_jam' => $durasiJam,
                'jam_masuk_target' => $jamMasuk,
                'jam_pulang_target' => $jamPulang,
                'batas_awal' => $batasAwal->format('H:i'),
                'batas_toleransi' => $batasToleransi->format('H:i'),
                'status_kehadiran' => $statusKehadiran,
                'menit_keterlambatan' => $menitKeterlambatan,
                'pesan' => $pesan,
                'is_terlambat' => $isTerlambat,
                'has_shift' => true,
            ];
        }

        // 2. KASUS PIMPINAN / MANAJEMEN (ADMIN & KEPALA SEKOLAH) -> JAM KERJA FLEKSIBEL
        if (in_array($userRole, ['admin', 'kepala_sekolah'], true)) {
            return [
                'shift_id' => 'fleksibel_manajemen',
                'jadwal_kerja_id' => null,
                'jadwal_sesi_id' => null,
                'shift_nama' => 'Jam Kerja Fleksibel (Manajemen)',
                'durasi_jam' => 8.00,
                'jam_masuk_target' => '-',
                'jam_pulang_target' => '-',
                'batas_awal' => '-',
                'batas_toleransi' => '-',
                'status_kehadiran' => 'tepat_waktu',
                'menit_keterlambatan' => 0,
                'pesan' => "Presensi masuk pimpinan/manajemen berhasil dicatat pada {$now->format('H:i')} WIB.",
                'is_terlambat' => false,
                'has_shift' => false,
            ];
        }

        // 3. KASUS TUTOR TANPA JADWAL SESI (SESI BELAJAR MANDIRI / FLEKSIBEL)
        if ($userRole === 'tutor') {
            return [
                'shift_id' => 'sesi_mandiri',
                'jadwal_kerja_id' => null,
                'jadwal_sesi_id' => null,
                'shift_nama' => 'Sesi Belajar Mandiri',
                'durasi_jam' => 2.00,
                'jam_masuk_target' => $now->format('H:i'),
                'jam_pulang_target' => $now->copy()->addHours(2)->format('H:i'),
                'batas_awal' => '-',
                'batas_toleransi' => '-',
                'status_kehadiran' => 'tepat_waktu',
                'menit_keterlambatan' => 0,
                'pesan' => "Presensi sesi belajar mandiri berhasil dicatat pada {$now->format('H:i')} WIB.",
                'is_terlambat' => false,
                'has_shift' => false,
            ];
        }

        // 4. KASUS EVALUASI DENGAN SHIFT (JIKA ADA SHIFT AKTIF DI DB ATAU PREFERRED KEY)
        if (! $shiftKey && is_object($user) && isset($user->id)) {
            $jadwalHarian = JadwalKerjaKaryawan::where('user_id', $user->id)
                ->whereDate('tanggal', $todayDate)
                ->first();
            if ($jadwalHarian && $jadwalHarian->jadwal_kerja_id) {
                $shiftKey = (string) $jadwalHarian->jadwal_kerja_id;
            }
        }

        $shift = $this->detectShift($now, $shiftKey, $kategoriTutorialId);

        if ($shift) {
            $shiftId = $shift['id'];
            $jadwalKerjaId = $shift['jadwal_kerja_id'] ?? null;
            $jadwalSesiId = null;
            $shiftNama = $shift['nama'];
            $durasiJam = (float) ($shift['durasi_jam'] ?? 8.00);
            $jamMasuk = $shift['jam_masuk'];
            $jamPulang = $shift['jam_pulang'];

            $earliestMinutes = (int) ($shift['earliest_minutes'] ?? config('presensi_sk.earliest_minutes', 30));
            $toleranceMinutes = (int) ($shift['tolerance_minutes'] ?? config('presensi_sk.tolerance_minutes', 30));

            $targetMasuk = Carbon::parse($todayDate.' '.$jamMasuk.':00', 'Asia/Jakarta');
            $batasAwal = $targetMasuk->copy()->subMinutes($earliestMinutes);
            $batasToleransi = $targetMasuk->copy()->addMinutes($toleranceMinutes);

            $menitKeterlambatan = 0;
            $statusKehadiran = 'tepat_waktu';
            $isTerlambat = false;
            $pesan = "Presensi masuk tepat waktu ({$shiftNama} {$jamMasuk} WIB).";

            if ($now->lt($batasAwal)) {
                $statusKehadiran = 'lebih_awal';
                $pesan = "Presensi masuk lebih awal dari jadwal {$shiftNama} ({$jamMasuk} WIB).";
            } elseif ($now->gt($batasToleransi)) {
                $statusKehadiran = 'terlambat';
                $isTerlambat = true;
                $menitKeterlambatan = (int) $targetMasuk->diffInMinutes($now, false);
                if ($menitKeterlambatan < 0) {
                    $menitKeterlambatan = 0;
                }
                $pesan = "Presensi masuk tercatat terlambat {$menitKeterlambatan} menit dari jadwal {$shiftNama} ({$jamMasuk} WIB).";
            }

            return [
                'shift_id' => $shiftId,
                'jadwal_kerja_id' => $jadwalKerjaId,
                'jadwal_sesi_id' => $jadwalSesiId,
                'shift_nama' => $shiftNama,
                'durasi_jam' => $durasiJam,
                'jam_masuk_target' => $jamMasuk,
                'jam_pulang_target' => $jamPulang,
                'batas_awal' => $batasAwal->format('H:i'),
                'batas_toleransi' => $batasToleransi->format('H:i'),
                'status_kehadiran' => $statusKehadiran,
                'menit_keterlambatan' => $menitKeterlambatan,
                'pesan' => $pesan,
                'is_terlambat' => $isTerlambat,
                'has_shift' => true,
            ];
        }

        // 5. TIDAK ADA SHIFT DI DATABASE: PRESENSI REGULER (FLEKSIBEL TANPA KETERLAMBATAN FIKTIF)
        $roleTitle = $userRole === 'magang' ? 'Magang' : 'Karyawan';

        return [
            'shift_id' => 'reguler',
            'jadwal_kerja_id' => null,
            'jadwal_sesi_id' => null,
            'shift_nama' => "Presensi Reguler {$roleTitle}",
            'durasi_jam' => 8.00,
            'jam_masuk_target' => '-',
            'jam_pulang_target' => '-',
            'batas_awal' => '-',
            'batas_toleransi' => '-',
            'status_kehadiran' => 'tepat_waktu',
            'menit_keterlambatan' => 0,
            'pesan' => "Presensi masuk {$roleTitle} berhasil dicatat pada {$now->format('H:i')} WIB.",
            'is_terlambat' => false,
            'has_shift' => false,
        ];
    }

    /**
     * Evaluasi kelayakan presensi pulang (Clock-Out) Tutor berdasarkan Kebijakan Waktu Presensi Terstandarisasi:
     * Kondisi A: Jam server mencapai (jam_pulang_rencana dikurangi early_checkout_minutes toleransi sebelum pulang).
     * ATAU
     * Kondisi B: Tutor telah memenuhi durasi mengajar minimal dalam menit (min_duration_minutes) sejak jam masuk aktual.
     *
     * @return array{
     *     bisa_pulang: bool,
     *     sisa_detik: int,
     *     sisa_menit: int,
     *     durasi_rencana_jam: float,
     *     durasi_rencana_menit: int,
     *     menit_efektif_wajib: int,
     *     early_checkout_minutes: int,
     *     jam_mulai_aktual: string,
     *     jam_pulang_rencana: string|null,
     *     target_waktu_buka: string,
     *     alasan_buka: string,
     *     pesan: string
     * }
     */
    public function calculateCheckOutEligibility(Presensi $presensi, ?Carbon $now = null): array
    {
        $tz = 'Asia/Jakarta';
        $currentTime = $now ? $now->copy()->setTimezone($tz) : Carbon::now($tz);
        $today = $currentTime->toDateString();
        $policy = $this->getPolicySettings();

        $tglPresensi = $presensi->tgl_presensi ? Carbon::parse($presensi->tgl_presensi)->toDateString() : $today;
        $jamMulaiStr = (string) ($presensi->jam_mulai ?: $currentTime->format('H:i:s'));
        $jamMulaiAktual = Carbon::parse($tglPresensi.' '.$jamMulaiStr, $tz);

        if ($jamMulaiAktual->greaterThan($currentTime)) {
            $jamMulaiAktual->subDay();
        }

        // Ambil JadwalSesi terkait
        $jadwalSesi = $presensi->jadwalSesi;
        if (! $jadwalSesi && $presensi->jadwal_sesi_id) {
            $jadwalSesi = JadwalSesi::find($presensi->jadwal_sesi_id);
        }
        $targetMuridId = $presensi->murid_id ?: $presensi->siswa_id;
        if (! $jadwalSesi && $presensi->tutor_id && $targetMuridId) {
            $jadwalSesi = JadwalSesi::where('tutor_id', $presensi->tutor_id)
                ->where('murid_id', $targetMuridId)
                ->whereDate('tanggal_rencana', $tglPresensi)
                ->first();
        }

        // Tentukan durasi rencana dalam jam & menit
        $durasiRencanaJam = (float) (
            $jadwalSesi?->durasi_jam
            ?: ($presensi->durasi_pilihan
            ?: ($presensi->kategoriTutorial?->durasi_jam ?: 2.0))
        );
        $durasiRencanaMenit = (int) max(15, round($durasiRencanaJam * 60));

        $earlyCheckoutMinutes = max(0, (int) $policy['early_checkout_minutes']);

        // Durasi efektif wajib = durasi sesi dikurangi toleransi menit sebelum jam selesai
        // (Contoh: Sesi 09:00 - 11:00 [120 mnt] dengan toleransi pulang 30 mnt sebelum selesai -> 90 mnt / jam 10:30 WIB)
        $menitEfektifWajib = max(1, $durasiRencanaMenit - $earlyCheckoutMinutes);
        $waktuBukaBerdasarkanDurasi = $jamMulaiAktual->copy()->addMinutes($menitEfektifWajib);

        // Kondisi A: Target Jam Selesai Jadwal dikurangi toleransi menit sebelum jam selesai
        $waktuBukaBerdasarkanJadwal = null;
        $jamPulangRencana = null;
        if ($jadwalSesi && $jadwalSesi->jam_pulang_rencana) {
            $jamPulangRencana = substr((string) $jadwalSesi->jam_pulang_rencana, 0, 5);
            $waktuSelesaiJadwal = Carbon::parse($tglPresensi.' '.$jamPulangRencana.':00', $tz);
            $waktuBukaBerdasarkanJadwal = $waktuSelesaiJadwal->copy()->subMinutes($earlyCheckoutMinutes);
        }

        // Tentukan waktu buka kepulangan:
        if ($waktuBukaBerdasarkanJadwal !== null) {
            if ($waktuBukaBerdasarkanJadwal->lte($waktuBukaBerdasarkanDurasi)) {
                $earliestUnlock = $waktuBukaBerdasarkanJadwal;
                $alasanKey = 'jadwal_selesai';
            } else {
                $earliestUnlock = $waktuBukaBerdasarkanDurasi;
                $alasanKey = 'durasi_terpenuhi';
            }
        } else {
            $earliestUnlock = $waktuBukaBerdasarkanDurasi;
            $alasanKey = 'durasi_terpenuhi';
        }

        $bisaPulang = $currentTime->gte($earliestUnlock);
        $sisaDetik = $bisaPulang ? 0 : (int) $currentTime->diffInSeconds($earliestUnlock, false);
        if ($sisaDetik < 0) {
            $sisaDetik = 0;
        }
        $sisaMenit = (int) ceil($sisaDetik / 60);

        if ($bisaPulang) {
            $pesan = 'Presensi pulang telah dibuka dan dapat dikirimkan sekarang.';
        } else {
            $targetFormat = $earliestUnlock->format('H:i');
            $detailAlasan = $jamPulangRencana
                ? "{$earlyCheckoutMinutes} menit sebelum jam selesai ({$jamPulangRencana} WIB)"
                : "{$earlyCheckoutMinutes} menit sebelum durasi sesi berakhir ({$menitEfektifWajib} menit mengajar)";
            $pesan = "Tunggu {$sisaMenit} menit lagi (hingga pukul {$targetFormat} WIB). Presensi pulang dibuka {$detailAlasan}.";
        }

        return [
            'bisa_pulang' => $bisaPulang,
            'sisa_detik' => $sisaDetik,
            'sisa_menit' => $sisaMenit,
            'durasi_rencana_jam' => $durasiRencanaJam,
            'durasi_rencana_menit' => $durasiRencanaMenit,
            'menit_efektif_wajib' => $menitEfektifWajib,
            'early_checkout_minutes' => $earlyCheckoutMinutes,
            'jam_mulai_aktual' => $jamMulaiAktual->format('H:i'),
            'jam_pulang_rencana' => $jamPulangRencana,
            'target_waktu_buka' => $earliestUnlock->format('H:i'),
            'alasan_buka' => $alasanKey,
            'pesan' => $pesan,
        ];
    }

    /**
     * Evaluasi kelayakan presensi pulang (Clock-Out) Mahasiswa Magang berdasarkan Kebijakan Waktu Presensi Terstandarisasi:
     * - Jika ada shift aktif / terdaftar, presensi pulang dibuka `early_checkout_minutes` menit sebelum `jam_pulang` shift.
     * - Jika tidak ada shift (presensi reguler fleksibel), presensi pulang dibuka setelah `min_duration_minutes` menit sejak jam masuk.
     *
     * @return array{
     *     bisa_pulang: bool,
     *     sisa_detik: int,
     *     sisa_menit: int,
     *     early_checkout_minutes: int,
     *     min_duration_minutes: int,
     *     jam_mulai_aktual: string,
     *     jam_pulang_target: string|null,
     *     target_waktu_buka: string,
     *     alasan_buka: string,
     *     pesan: string
     * }
     */
    public function calculateMagangCheckOutEligibility(PresensiKaryawan $presensi, ?Carbon $now = null): array
    {
        $tz = 'Asia/Jakarta';
        $currentTime = $now ? $now->copy()->setTimezone($tz) : Carbon::now($tz);
        $today = $currentTime->toDateString();
        $policy = $this->getPolicySettings();

        $tglPresensi = $presensi->tgl_presensi ? Carbon::parse($presensi->tgl_presensi)->toDateString() : $today;
        $jamMulaiStr = (string) ($presensi->jam_mulai ?: $currentTime->format('H:i:s'));
        $jamMulaiAktual = Carbon::parse($tglPresensi.' '.$jamMulaiStr, $tz);

        if ($jamMulaiAktual->greaterThan($currentTime)) {
            $jamMulaiAktual->subDay();
        }

        $earlyCheckoutMinutes = max(0, (int) $policy['early_checkout_minutes']);
        $minDurationMinutes = max(1, (int) $policy['min_duration_minutes']);

        $jadwalKerja = $presensi->jadwalKerja;
        if (! $jadwalKerja && $presensi->jadwal_kerja_id) {
            $jadwalKerja = JadwalKerja::find($presensi->jadwal_kerja_id);
        }

        if (! $jadwalKerja && $presensi->user_id) {
            $jadwalHarian = JadwalKerjaKaryawan::where('user_id', $presensi->user_id)
                ->whereDate('tanggal', $tglPresensi)
                ->first();
            if ($jadwalHarian && $jadwalHarian->jadwal_kerja_id) {
                $jadwalKerja = JadwalKerja::find($jadwalHarian->jadwal_kerja_id);
            }
        }

        $jamPulangTarget = null;
        if ($jadwalKerja && $jadwalKerja->jam_pulang) {
            $jamPulangTarget = substr((string) $jadwalKerja->jam_pulang, 0, 5);
        } else {
            $detectedShift = $this->detectShift($jamMulaiAktual);
            if ($detectedShift && ! empty($detectedShift['jam_pulang']) && $detectedShift['jam_pulang'] !== '-') {
                $jamPulangTarget = substr((string) $detectedShift['jam_pulang'], 0, 5);
            }
        }

        if ($jamPulangTarget) {
            $waktuSelesaiShift = Carbon::parse($tglPresensi.' '.$jamPulangTarget.':00', $tz);
            if ($waktuSelesaiShift->lte($jamMulaiAktual)) {
                $earliestUnlock = $jamMulaiAktual->copy()->addMinutes($minDurationMinutes);
                $alasanKey = 'durasi_terpenuhi';
            } else {
                $earliestUnlock = $waktuSelesaiShift->copy()->subMinutes($earlyCheckoutMinutes);
                $alasanKey = 'jadwal_selesai';
            }
        } else {
            $earliestUnlock = $jamMulaiAktual->copy()->addMinutes($minDurationMinutes);
            $alasanKey = 'durasi_terpenuhi';
        }

        $bisaPulang = $currentTime->gte($earliestUnlock);
        $sisaDetik = $bisaPulang ? 0 : (int) $currentTime->diffInSeconds($earliestUnlock, false);
        if ($sisaDetik < 0) {
            $sisaDetik = 0;
        }
        $sisaMenit = (int) ceil($sisaDetik / 60);

        if ($bisaPulang) {
            $pesan = 'Presensi pulang magang telah dibuka dan dapat dikirimkan sekarang.';
        } else {
            $targetFormat = $earliestUnlock->format('H:i');
            $detailAlasan = $alasanKey === 'jadwal_selesai'
                ? "mendekati jam pulang shift ({$jamPulangTarget} WIB, toleransi {$earlyCheckoutMinutes} menit sebelum pulang)"
                : "memenuhi durasi minimal kehadiran ({$minDurationMinutes} menit)";
            $pesan = "Tunggu {$sisaMenit} menit lagi (hingga pukul {$targetFormat} WIB). Presensi pulang dibuka saat {$detailAlasan}.";
        }

        return [
            'bisa_pulang' => $bisaPulang,
            'sisa_detik' => $sisaDetik,
            'sisa_menit' => $sisaMenit,
            'early_checkout_minutes' => $earlyCheckoutMinutes,
            'min_duration_minutes' => $minDurationMinutes,
            'jam_mulai_aktual' => $jamMulaiAktual->format('H:i'),
            'jam_pulang_target' => $jamPulangTarget,
            'target_waktu_buka' => $earliestUnlock->format('H:i'),
            'alasan_buka' => $alasanKey,
            'pesan' => $pesan,
        ];
    }
}
