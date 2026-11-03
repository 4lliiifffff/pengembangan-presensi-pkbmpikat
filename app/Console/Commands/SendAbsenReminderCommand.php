<?php

namespace App\Console\Commands;

use App\Models\JadwalKerja;
use App\Models\JadwalSesi;
use App\Models\Magang;
use App\Models\Murid;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\PresensiMandiriMurid;
use App\Models\Tutor;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendAbsenReminderCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'presensi:send-reminder 
                            {--type=morning : Tipe pengingat: morning, upcoming, late-warning, clockout, clockout-overdue, late-summary, pending-approvals} 
                            {--role=all : Target role: all, tutor, murid, siswa, magang, kepsek, admin} 
                            {--user_id= : ID user spesifik} 
                            {--tutor_id= : ID spesifik tutor (kompatibilitas)} 
                            {--message= : Custom pesan pengingat}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim notifikasi pengingat presensi, jadwal mendatang, peringatan terlambat, dan status Web Push multi-role';

    /**
     * Execute the console command.
     */
    public function handle(WebPushService $webPushService): int
    {
        $tz = 'Asia/Jakarta';
        $today = Carbon::today($tz)->toDateString();
        $now = Carbon::now($tz);

        $type = (string) $this->option('type');
        $targetRole = (string) $this->option('role');
        $userId = $this->option('user_id');
        $tutorId = $this->option('tutor_id');
        $customMessage = $this->option('message');

        if ($tutorId) {
            $targetRole = 'tutor';
            $tutorObj = Tutor::find($tutorId);
            if ($tutorObj?->user_id) {
                $userId = $tutorObj->user_id;
            }
        }

        $totalSent = 0;

        $this->info("Memulai dispatch reminder [Type: {$type}, Role: {$targetRole}] pada {$now->toDateTimeString()} WIB");

        if ($type === 'morning') {
            $totalSent += $this->handleMorningReminders($webPushService, $today, $targetRole, $userId, $customMessage);
        } elseif ($type === 'upcoming') {
            $totalSent += $this->handleUpcomingReminders($webPushService, $today, $now, $targetRole, $userId, $customMessage);
        } elseif ($type === 'late-warning') {
            $totalSent += $this->handleLateWarningReminders($webPushService, $today, $now, $targetRole, $userId, $customMessage);
        } elseif ($type === 'clockout') {
            $totalSent += $this->handleClockoutReminders($webPushService, $today, $now, $targetRole, $userId, $customMessage);
        } elseif ($type === 'clockout-overdue') {
            $totalSent += $this->handleClockoutOverdueReminders($webPushService, $today, $now, $targetRole, $userId, $customMessage);
        } elseif ($type === 'late-summary') {
            $totalSent += $this->handleLateSummaryReminders($webPushService, $today, $now, $customMessage);
        } elseif ($type === 'pending-approvals') {
            $totalSent += $this->handlePendingApprovals($webPushService, $customMessage);
        } else {
            $this->error("Tipe pengingat '{$type}' tidak valid. Gunakan: morning, upcoming, late-warning, clockout, clockout-overdue, late-summary, atau pending-approvals.");

            return self::FAILURE;
        }

        $this->info("Selesai. Total notifikasi berhasil dikirim: {$totalSent}");

        return self::SUCCESS;
    }

    /**
     * Kirim pengingat pagi hari (Jadwal Mengajar, Sesi Belajar Murid, Shift Magang).
     */
    protected function handleMorningReminders(WebPushService $webPushService, string $today, string $targetRole, ?string $userId, ?string $customMessage): int
    {
        $sentCount = 0;

        // 1. Pengingat Sesi Mengajar untuk Tutor
        if (in_array($targetRole, ['all', 'tutor'])) {
            $tutors = Tutor::with('user')
                ->whereHas('user', fn ($q) => $q->where('is_active', 1)->when($userId, fn ($u) => $u->where('id', $userId)))
                ->get();

            foreach ($tutors as $tutor) {
                if (! $tutor->user) {
                    continue;
                }

                // Cek jadwal sesi hari ini
                $sesiHariIni = JadwalSesi::with(['murid', 'kategoriTutorial'])
                    ->where('tutor_id', $tutor->id)
                    ->whereDate('tanggal_rencana', $today)
                    ->where('status', 'terjadwal')
                    ->orderBy('jam_masuk_rencana')
                    ->get();

                $hasAbsenToday = Presensi::where('tutor_id', $tutor->id)
                    ->whereDate('tgl_presensi', $today)
                    ->exists();

                if (! $hasAbsenToday) {
                    if ($sesiHariIni->isNotEmpty()) {
                        $firstSesi = $sesiHariIni->first();
                        $jamMulai = substr((string) $firstSesi->jam_masuk_rencana, 0, 5);
                        $count = $sesiHariIni->count();
                        $body = $customMessage ?: "Halo {$tutor->nama_lengkap}, hari ini Anda memiliki {$count} sesi mengajar. Sesi pertama mulai pukul {$jamMulai} WIB.";
                    } else {
                        $body = $customMessage ?: "Halo {$tutor->nama_lengkap}, jangan lupa melakukan presensi Clock-In jika ada jadwal mengajar hari ini.";
                    }

                    $sent = $webPushService->sendToUser($tutor->user, [
                        'title' => '⏰ Pengingat Mengajar Hari Ini',
                        'body' => $body,
                        'url' => route('tutor.presensi'),
                    ]);

                    if ($sent > 0) {
                        $this->line(" → Tutor {$tutor->nama_lengkap}: terkirim {$sent} perangkat");
                        $sentCount += $sent;
                    }
                }
            }
        }

        // 2. Pengingat Sesi Belajar untuk Murid
        if (in_array($targetRole, ['all', 'murid', 'siswa'])) {
            $murids = Murid::with('user')
                ->where('status_murid', 'aktif')
                ->whereHas('user', fn ($q) => $q->where('is_active', 1)->when($userId, fn ($u) => $u->where('id', $userId)))
                ->get();

            foreach ($murids as $murid) {
                if (! $murid->user) {
                    continue;
                }

                // Cek apakah murid punya sesi hari ini
                $sesiHariIni = JadwalSesi::with(['tutor', 'kategoriTutorial'])
                    ->where('murid_id', $murid->id)
                    ->whereDate('tanggal_rencana', $today)
                    ->where('status', 'terjadwal')
                    ->orderBy('jam_masuk_rencana')
                    ->first();

                $hasAbsenToday = PresensiMandiriMurid::where('murid_id', $murid->id)
                    ->whereDate('tgl_presensi', $today)
                    ->exists();

                if ($sesiHariIni && ! $hasAbsenToday) {
                    $jamMulai = substr((string) $sesiHariIni->jam_masuk_rencana, 0, 5);
                    $tutorName = $sesiHariIni->tutor?->nama_lengkap ?? 'Tutor PKBM';
                    $mapel = $sesiHariIni->kategoriTutorial?->nama_kategori ?? 'Tutorial KBM';

                    $body = $customMessage ?: "Halo {$murid->nama_murid}, Anda memiliki jadwal belajar {$mapel} bersama Tutor {$tutorName} pukul {$jamMulai} WIB hari ini. Semangat belajar!";

                    $sent = $webPushService->sendToUser($murid->user, [
                        'title' => '📚 Jadwal Belajar Hari Ini',
                        'body' => $body,
                        'url' => route('murid.jadwal'),
                    ]);

                    if ($sent > 0) {
                        $this->line(" → Murid {$murid->nama_murid}: terkirim {$sent} perangkat");
                        $sentCount += $sent;
                    }
                }
            }
        }

        // 3. Pengingat Shift Masuk untuk Magang
        if (in_array($targetRole, ['all', 'magang'])) {
            $magangs = Magang::with('user')
                ->where('status', 'aktif')
                ->whereHas('user', fn ($q) => $q->where('is_active', 1)->when($userId, fn ($u) => $u->where('id', $userId)))
                ->get();

            foreach ($magangs as $m) {
                if (! $m->user) {
                    continue;
                }

                $hasAbsenToday = PresensiKaryawan::where('user_id', $m->user_id)
                    ->whereDate('tgl_presensi', $today)
                    ->exists();

                if (! $hasAbsenToday) {
                    $body = $customMessage ?: "Halo {$m->nama_lengkap}, jangan lupa melakukan presensi masuk magang PKBM Pikat hari ini.";

                    $sent = $webPushService->sendToUser($m->user, [
                        'title' => '⏰ Pengingat Presensi Magang',
                        'body' => $body,
                        'url' => route('magang.presensi'),
                    ]);

                    if ($sent > 0) {
                        $this->line(" → Magang {$m->nama_lengkap}: terkirim {$sent} perangkat");
                        $sentCount += $sent;
                    }
                }
            }
        }

        return $sentCount;
    }

    /**
     * Kirim pengingat Clock-Out / Presensi Pulang bagi yang belum checkout.
     */
    protected function handleClockoutReminders(WebPushService $webPushService, string $today, Carbon $now, string $targetRole, ?string $userId, ?string $customMessage): int
    {
        $sentCount = 0;

        // 1. Pengingat Pulang untuk Tutor yang sedang mengajar (sudah >= 1 jam)
        if (in_array($targetRole, ['all', 'tutor'])) {
            $activeTutorPresensi = Presensi::with('tutor.user')
                ->whereDate('tgl_presensi', $today)
                ->whereNotNull('foto_mulai')
                ->whereNull('foto_selesai')
                ->get();

            foreach ($activeTutorPresensi as $presensi) {
                $user = $presensi->tutor?->user;
                if (! $user || ($userId && $user->id != $userId)) {
                    continue;
                }

                try {
                    $jamMulaiDt = Carbon::parse($today.' '.$presensi->jam_mulai, 'Asia/Jakarta');
                    $diffMinutes = $jamMulaiDt->diffInMinutes($now, false);

                    // Jika sesi sudah berlangsung minimal 60 menit
                    if ($diffMinutes >= 60) {
                        $body = $customMessage ?: "Halo {$presensi->tutor->nama_lengkap}, sesi mengajar Anda telah berjalan. Jangan lupa ambil foto presensi pulang untuk verifikasi honor ya!";

                        $sent = $webPushService->sendToUser($user, [
                            'title' => '🏁 Pengingat Presensi Pulang',
                            'body' => $body,
                            'url' => route('tutor.presensi'),
                        ]);

                        if ($sent > 0) {
                            $this->line(" → Tutor Checkout {$presensi->tutor->nama_lengkap}: terkirim {$sent} perangkat");
                            $sentCount += $sent;
                        }
                    }
                } catch (\Throwable) {
                }
            }
        }

        // 2. Pengingat Pulang untuk Magang berdasarkan Jadwal Kerja Aktif
        if (in_array($targetRole, ['all', 'magang'])) {
            $shifts = JadwalKerja::where('is_aktif', 1)->get();
            if ($shifts->isEmpty()) {
                $shifts = collect([(object) [
                    'nama_shift' => 'Shift Reguler Magang',
                    'jam_masuk' => '08:00:00',
                    'jam_pulang' => '16:00:00',
                ]]);
            }

            foreach ($shifts as $shift) {
                $jamPulangDt = Carbon::parse($today.' '.$shift->jam_pulang, 'Asia/Jakarta');
                if ($now->greaterThanOrEqualTo($jamPulangDt->copy()->subMinutes(30))) {
                    $activeMagangPresensi = PresensiKaryawan::with('user')
                        ->whereDate('tgl_presensi', $today)
                        ->whereNotNull('foto_mulai')
                        ->whereNull('foto_selesai')
                        ->get();

                    foreach ($activeMagangPresensi as $presensi) {
                        $user = $presensi->user;
                        if (! $user || ($userId && $user->id != $userId)) {
                            continue;
                        }

                        $nama = $user->nama_lengkap ?? ($user->name ?? 'Peserta Magang');
                        $body = $customMessage ?: "Halo {$nama}, jam kerja {$shift->nama_shift} telah mendekati selesai. Silakan lakukan presensi pulang.";

                        $sent = $webPushService->sendToUser($user, [
                            'title' => '🏁 Pengingat Checkout Magang',
                            'body' => $body,
                            'url' => route('magang.presensi'),
                        ]);

                        if ($sent > 0) {
                            $this->line(" → Magang Checkout {$nama}: terkirim {$sent} perangkat");
                            $sentCount += $sent;
                        }
                    }
                }
            }
        }

        return $sentCount;
    }

    /**
     * Kirim notifikasi sesi presensi mendatang (15-30 menit sebelum sesi dimulai).
     */
    protected function handleUpcomingReminders(WebPushService $webPushService, string $today, Carbon $now, string $targetRole, ?string $userId, ?string $customMessage): int
    {
        $sentCount = 0;
        $maxWindowMinutes = 35; // Cari sesi dalam rentang 1 s.d. 35 menit mendatang

        // 1. Sesi KBM Mendatang untuk Tutor & Murid
        $sesiMendatang = JadwalSesi::with(['tutor.user', 'murid.user', 'kategoriTutorial'])
            ->whereDate('tanggal_rencana', $today)
            ->where('status', 'terjadwal')
            ->whereNull('presensi_id')
            ->where('jam_masuk_rencana', '>=', $now->format('H:i:s'))
            ->where('jam_masuk_rencana', '<=', $now->copy()->addMinutes($maxWindowMinutes)->format('H:i:s'))
            ->get();

        foreach ($sesiMendatang as $sesi) {
            $jamMulaiDt = Carbon::parse($today.' '.$sesi->jam_masuk_rencana, 'Asia/Jakarta');
            $diffMinutes = max(1, (int) $now->diffInMinutes($jamMulaiDt, false));
            $jamMulaiStr = substr((string) $sesi->jam_masuk_rencana, 0, 5);
            $namaMapel = $sesi->kategoriTutorial?->nama_kategori ?? 'Tutorial KBM';

            // Kirim ke Tutor
            if (in_array($targetRole, ['all', 'tutor']) && $sesi->tutor?->user) {
                $tutorUser = $sesi->tutor->user;
                if (! $userId || $tutorUser->id == $userId) {
                    $cacheKey = "notif_upcoming_tutor_{$sesi->id}_{$today}";
                    if (! Cache::has($cacheKey)) {
                        $namaMurid = $sesi->murid?->nama_murid ?? 'Murid';
                        $body = $customMessage ?: "Halo {$sesi->tutor->nama_lengkap}, sesi mengajar {$namaMapel} bersama {$namaMurid} akan dimulai pukul {$jamMulaiStr} WIB ({$diffMinutes} menit lagi). Bersiaplah melakukan presensi masuk.";

                        $sent = $webPushService->sendUpcomingSchedule(
                            $tutorUser,
                            '⏰ Pengingat: Sesi Mengajar Mendatang',
                            $body,
                            route('tutor.presensi')
                        );

                        if ($sent > 0) {
                            Cache::put($cacheKey, true, now()->addHours(4));
                            $this->line(" → Upcoming Sesi Tutor {$sesi->tutor->nama_lengkap}: terkirim {$sent} perangkat");
                            $sentCount += $sent;
                        }
                    }
                }
            }

            // Kirim ke Murid
            if (in_array($targetRole, ['all', 'murid', 'siswa']) && $sesi->murid?->user && empty($sesi->presensi_murid_id)) {
                $muridUser = $sesi->murid->user;
                if (! $userId || $muridUser->id == $userId) {
                    $cacheKey = "notif_upcoming_murid_{$sesi->id}_{$today}";
                    if (! Cache::has($cacheKey)) {
                        $namaTutor = $sesi->tutor?->nama_lengkap ?? 'Tutor PKBM';
                        $body = $customMessage ?: "Halo {$sesi->murid->nama_murid}, sesi belajar {$namaMapel} bersama Tutor {$namaTutor} akan dimulai pukul {$jamMulaiStr} WIB ({$diffMinutes} menit lagi). Siapkan diri Anda!";

                        $sent = $webPushService->sendUpcomingSchedule(
                            $muridUser,
                            '📚 Pengingat: Sesi Belajar Mendatang',
                            $body,
                            route('murid.jadwal')
                        );

                        if ($sent > 0) {
                            Cache::put($cacheKey, true, now()->addHours(4));
                            $this->line(" → Upcoming Sesi Murid {$sesi->murid->nama_murid}: terkirim {$sent} perangkat");
                            $sentCount += $sent;
                        }
                    }
                }
            }
        }

        // 2. Shift Magang Mendatang berdasarkan Jadwal Kerja Aktif
        if (in_array($targetRole, ['all', 'magang'])) {
            $shifts = JadwalKerja::where('is_aktif', 1)->get();
            if ($shifts->isEmpty()) {
                $shifts = collect([(object) [
                    'id' => 1,
                    'nama_shift' => 'Shift Reguler Magang',
                    'jam_masuk' => '08:00:00',
                    'jam_pulang' => '16:00:00',
                    'tolerance_minutes' => 15,
                ]]);
            }

            foreach ($shifts as $shift) {
                $jamMasukDt = Carbon::parse($today.' '.$shift->jam_masuk, 'Asia/Jakarta');
                $diffMinutes = (int) $now->diffInMinutes($jamMasukDt, false);

                // Cek apakah waktu saat ini berada dalam rentang 1 s.d. 35 menit sebelum jam masuk shift
                if ($diffMinutes >= 0 && $diffMinutes <= $maxWindowMinutes) {
                    $magangs = Magang::with('user')
                        ->where('status', 'aktif')
                        ->whereHas('user', fn ($q) => $q->where('is_active', 1)->when($userId, fn ($u) => $u->where('id', $userId)))
                        ->get();

                    $jamMasukStr = substr((string) $shift->jam_masuk, 0, 5);

                    foreach ($magangs as $m) {
                        if (! $m->user) {
                            continue;
                        }

                        $hasAbsen = PresensiKaryawan::where('user_id', $m->user_id)->whereDate('tgl_presensi', $today)->exists();
                        if (! $hasAbsen) {
                            $cacheKey = "notif_upcoming_magang_{$m->id}_{$shift->id}_{$today}";
                            if (! Cache::has($cacheKey)) {
                                $namaShift = $shift->nama_shift ?? 'Shift Magang';
                                $body = $customMessage ?: "Halo {$m->nama_lengkap}, jam kerja {$namaShift} dimulai pukul {$jamMasukStr} WIB ({$diffMinutes} menit lagi). Silakan bersiap dan lakukan presensi saat tiba di lokasi.";

                                $sent = $webPushService->sendUpcomingSchedule(
                                    $m->user,
                                    '⏰ Pengingat: Jam Kerja Magang Segera Dimulai',
                                    $body,
                                    route('magang.presensi')
                                );

                                if ($sent > 0) {
                                    Cache::put($cacheKey, true, now()->addHours(4));
                                    $this->line(" → Upcoming Magang {$m->nama_lengkap}: terkirim {$sent} perangkat");
                                    $sentCount += $sent;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $sentCount;
    }

    /**
     * Kirim peringatan presensi terlambat (melewati jam rencana/toleransi namun belum absen masuk).
     */
    protected function handleLateWarningReminders(WebPushService $webPushService, string $today, Carbon $now, string $targetRole, ?string $userId, ?string $customMessage): int
    {
        $sentCount = 0;

        // 1. Peringatan Sesi Mengajar Terlambat untuk Tutor & Murid
        $activeSesiHariIni = JadwalSesi::with(['tutor.user', 'murid.user', 'kategoriTutorial'])
            ->whereDate('tanggal_rencana', $today)
            ->whereIn('status', ['terjadwal'])
            ->where('jam_masuk_rencana', '<=', $now->format('H:i:s'))
            ->get();

        foreach ($activeSesiHariIni as $sesi) {
            $jamMulaiDt = Carbon::parse($today.' '.$sesi->jam_masuk_rencana, 'Asia/Jakarta');
            $jamSelesaiDt = Carbon::parse($today.' '.$sesi->jam_pulang_rencana, 'Asia/Jakarta');

            // Abaikan jika sesi telah terlewat jauh (sudah lewat jam selesai)
            if ($now->greaterThanOrEqualTo($jamSelesaiDt)) {
                continue;
            }

            $lateMinutes = (int) $jamMulaiDt->diffInMinutes($now, false);

            // Beri peringatan jika sudah terlambat >= 10 menit
            if ($lateMinutes >= 10) {
                $jamMulaiStr = substr((string) $sesi->jam_masuk_rencana, 0, 5);
                $namaMapel = $sesi->kategoriTutorial?->nama_kategori ?? 'Tutorial KBM';

                // Peringatan ke Tutor yang belum clock-in
                if (in_array($targetRole, ['all', 'tutor']) && $sesi->tutor?->user && empty($sesi->presensi_id)) {
                    $tutorUser = $sesi->tutor->user;
                    if (! $userId || $tutorUser->id == $userId) {
                        $cacheKey = "notif_late_tutor_{$sesi->id}_{$today}";
                        if (! Cache::has($cacheKey)) {
                            $namaMurid = $sesi->murid?->nama_murid ?? 'Murid';
                            $body = $customMessage ?: "Halo {$sesi->tutor->nama_lengkap}, sesi KBM {$namaMapel} bersama {$namaMurid} telah dimulai sejak pukul {$jamMulaiStr} WIB (terlambat {$lateMinutes} menit) dan belum tercatat presensi. Harap segera melakukan presensi masuk!";

                            $sent = $webPushService->sendLateWarning(
                                $tutorUser,
                                '⚠️ Peringatan Keterlambatan Presensi Mengajar',
                                $body,
                                route('tutor.presensi')
                            );

                            if ($sent > 0) {
                                Cache::put($cacheKey, true, now()->addHours(4));
                                $this->line(" → Late Warning Tutor {$sesi->tutor->nama_lengkap}: terkirim {$sent} perangkat");
                                $sentCount += $sent;
                            }
                        }
                    }
                }

                // Peringatan ke Murid yang belum hadir/presensi
                if (in_array($targetRole, ['all', 'murid', 'siswa']) && $sesi->murid?->user && empty($sesi->presensi_murid_id)) {
                    $muridUser = $sesi->murid->user;
                    if (! $userId || $muridUser->id == $userId) {
                        $cacheKey = "notif_late_murid_{$sesi->id}_{$today}";
                        if (! Cache::has($cacheKey)) {
                            $namaTutor = $sesi->tutor?->nama_lengkap ?? 'Tutor';
                            $body = $customMessage ?: "Halo {$sesi->murid->nama_murid}, sesi belajar {$namaMapel} bersama Tutor {$namaTutor} telah berlangsung {$lateMinutes} menit. Harap segera hadir di sekolah dan lakukan presensi mandiri!";

                            $sent = $webPushService->sendLateWarning(
                                $muridUser,
                                '⚠️ Peringatan Belum Hadir di Sesi Belajar',
                                $body,
                                route('murid.presensi')
                            );

                            if ($sent > 0) {
                                Cache::put($cacheKey, true, now()->addHours(4));
                                $this->line(" → Late Warning Murid {$sesi->murid->nama_murid}: terkirim {$sent} perangkat");
                                $sentCount += $sent;
                            }
                        }
                    }
                }
            }
        }

        // 2. Peringatan Masuk Magang Terlambat berdasarkan Jadwal Kerja Aktif
        if (in_array($targetRole, ['all', 'magang'])) {
            $shifts = JadwalKerja::where('is_aktif', 1)->get();
            if ($shifts->isEmpty()) {
                $shifts = collect([(object) [
                    'id' => 1,
                    'nama_shift' => 'Shift Reguler Magang',
                    'jam_masuk' => '08:00:00',
                    'jam_pulang' => '16:00:00',
                    'tolerance_minutes' => 15,
                ]]);
            }

            foreach ($shifts as $shift) {
                $jamMasukDt = Carbon::parse($today.' '.$shift->jam_masuk, 'Asia/Jakarta');
                $jamPulangDt = Carbon::parse($today.' '.$shift->jam_pulang, 'Asia/Jakarta');
                $tolerance = $shift->tolerance_minutes ?? 15;
                $batasToleransiDt = $jamMasukDt->copy()->addMinutes($tolerance);

                // Jika sudah melewati batas toleransi masuk dan belum melewati jam pulang shift
                if ($now->greaterThanOrEqualTo($batasToleransiDt) && $now->lessThan($jamPulangDt)) {
                    $lateMins = (int) $jamMasukDt->diffInMinutes($now);
                    $jamMasukStr = substr((string) $shift->jam_masuk, 0, 5);

                    $magangs = Magang::with('user')
                        ->where('status', 'aktif')
                        ->whereHas('user', fn ($q) => $q->where('is_active', 1)->when($userId, fn ($u) => $u->where('id', $userId)))
                        ->get();

                    foreach ($magangs as $m) {
                        if (! $m->user) {
                            continue;
                        }

                        $hasAbsen = PresensiKaryawan::where('user_id', $m->user_id)->whereDate('tgl_presensi', $today)->exists();
                        if (! $hasAbsen) {
                            $cacheKey = "notif_late_magang_{$m->id}_{$shift->id}_{$today}";
                            if (! Cache::has($cacheKey)) {
                                $namaShift = $shift->nama_shift ?? 'Shift Magang';
                                $body = $customMessage ?: "Halo {$m->nama_lengkap}, Anda belum melakukan presensi masuk {$namaShift} hari ini (terlambat {$lateMins} menit dari jam {$jamMasukStr} WIB). Harap segera melakukan presensi masuk!";

                                $sent = $webPushService->sendLateWarning(
                                    $m->user,
                                    '⚠️ Peringatan Presensi Masuk Magang Terlambat',
                                    $body,
                                    route('magang.presensi')
                                );

                                if ($sent > 0) {
                                    Cache::put($cacheKey, true, now()->addHours(4));
                                    $this->line(" → Late Warning Magang {$m->nama_lengkap}: terkirim {$sent} perangkat");
                                    $sentCount += $sent;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $sentCount;
    }

    /**
     * Kirim peringatan presensi pulang terlewat (jam selesai sesi telah berakhir namun foto pulang belum diambil).
     */
    protected function handleClockoutOverdueReminders(WebPushService $webPushService, string $today, Carbon $now, string $targetRole, ?string $userId, ?string $customMessage): int
    {
        $sentCount = 0;

        // 1. Sesi Tutor yang sudah selesai waktu rencananya namun belum upload foto presensi pulang
        if (in_array($targetRole, ['all', 'tutor'])) {
            $overdueSesi = JadwalSesi::with(['tutor.user', 'murid', 'kategoriTutorial', 'presensi'])
                ->whereDate('tanggal_rencana', $today)
                ->whereIn('status', ['terjadwal', 'hadir'])
                ->where('jam_pulang_rencana', '<=', $now->format('H:i:s'))
                ->get();

            foreach ($overdueSesi as $sesi) {
                $user = $sesi->tutor?->user;
                if (! $user || ($userId && $user->id != $userId)) {
                    continue;
                }

                // Periksa apakah tutor sudah mulai presensi tapi foto selesai masih kosong
                $presensi = $sesi->presensi ?? Presensi::where('tutor_id', $sesi->tutor_id)
                    ->whereDate('tgl_presensi', $today)
                    ->first();

                if ($presensi && $presensi->foto_mulai && empty($presensi->foto_selesai)) {
                    $cacheKey = "notif_clockout_overdue_{$sesi->id}_{$today}";
                    if (! Cache::has($cacheKey)) {
                        $jamSelesaiStr = substr((string) $sesi->jam_pulang_rencana, 0, 5);
                        $namaMurid = $sesi->murid?->nama_murid ?? 'Murid';
                        $body = $customMessage ?: "Halo {$sesi->tutor->nama_lengkap}, sesi mengajar bersama {$namaMurid} telah berakhir pada pukul {$jamSelesaiStr} WIB. Harap segera mengambil foto presensi pulang untuk verifikasi honor Anda.";

                        $sent = $webPushService->sendClockoutReminder(
                            $user,
                            '🏁 Peringatan Presensi Pulang Terlewat',
                            $body,
                            route('tutor.presensi')
                        );

                        if ($sent > 0) {
                            Cache::put($cacheKey, true, now()->addHours(4));
                            $this->line(" → Overdue Checkout Tutor {$sesi->tutor->nama_lengkap}: terkirim {$sent} perangkat");
                            $sentCount += $sent;
                        }
                    }
                }
            }
        }

        // 2. Magang yang sudah lewat jam operasional shift dan belum checkout
        if (in_array($targetRole, ['all', 'magang'])) {
            $shifts = JadwalKerja::where('is_aktif', 1)->get();
            if ($shifts->isEmpty()) {
                $shifts = collect([(object) [
                    'id' => 1,
                    'nama_shift' => 'Shift Reguler Magang',
                    'jam_masuk' => '08:00:00',
                    'jam_pulang' => '16:00:00',
                ]]);
            }

            foreach ($shifts as $shift) {
                $jamPulangDt = Carbon::parse($today.' '.$shift->jam_pulang, 'Asia/Jakarta');
                if ($now->greaterThanOrEqualTo($jamPulangDt)) {
                    $activeMagang = PresensiKaryawan::with('user')
                        ->whereDate('tgl_presensi', $today)
                        ->whereNotNull('foto_mulai')
                        ->whereNull('foto_selesai')
                        ->get();

                    foreach ($activeMagang as $presensi) {
                        $user = $presensi->user;
                        if (! $user || ($userId && $user->id != $userId)) {
                            continue;
                        }

                        $cacheKey = "notif_clockout_overdue_magang_{$presensi->id}_{$today}";
                        if (! Cache::has($cacheKey)) {
                            $nama = $user->nama_lengkap ?? ($user->name ?? 'Peserta Magang');
                            $body = $customMessage ?: "Halo {$nama}, jam kerja {$shift->nama_shift} telah berakhir. Pastikan Anda melakukan presensi pulang sebelum meninggalkan instansi.";

                            $sent = $webPushService->sendClockoutReminder(
                                $user,
                                '🏁 Peringatan Segera Checkout Magang',
                                $body,
                                route('magang.presensi')
                            );

                            if ($sent > 0) {
                                Cache::put($cacheKey, true, now()->addHours(4));
                                $this->line(" → Overdue Checkout Magang {$nama}: terkirim {$sent} perangkat");
                                $sentCount += $sent;
                            }
                        }
                    }
                }
            }
        }

        return $sentCount;
    }

    /**
     * Kirim ringkasan rekapitulasi keterlambatan presensi harian kepada Kepala Sekolah & Admin.
     */
    protected function handleLateSummaryReminders(WebPushService $webPushService, string $today, Carbon $now, ?string $customMessage): int
    {
        $lateTutorsCount = Presensi::whereDate('tgl_presensi', $today)
            ->where(function ($q) {
                $q->where('status_kehadiran', 'terlambat')
                    ->orWhere('menit_keterlambatan', '>', 0);
            })
            ->count();

        $lateMuridsCount = PresensiMandiriMurid::whereDate('tgl_presensi', $today)
            ->where(function ($q) {
                $q->where('status_kehadiran', 'terlambat')
                    ->orWhere('menit_keterlambatan', '>', 0);
            })
            ->count();

        $totalLate = $lateTutorsCount + $lateMuridsCount;
        if ($totalLate <= 0) {
            $this->line("Tidak ada presensi terlambat tercatat untuk hari ini ({$today}).");

            return 0;
        }

        $cacheKey = "notif_late_summary_{$today}_block_{$now->hour}";
        if (Cache::has($cacheKey)) {
            $this->line("Rekap keterlambatan untuk blok jam {$now->hour} sudah pernah dikirim.");

            return 0;
        }

        $body = $customMessage ?: "Laporan keterlambatan hari ini: Terdapat {$totalLate} presensi terlambat ({$lateTutorsCount} tutor, {$lateMuridsCount} murid). Klik untuk meninjau detail di dashboard.";

        $sent = $webPushService->sendManagementAlert(
            '📊 Rekap Keterlambatan Presensi Hari Ini',
            $body,
            route('kepsek.dashboard')
        );

        if ($sent > 0) {
            Cache::put($cacheKey, true, now()->addHours(2));
            $this->line(" → Rekap Keterlambatan ke Manajemen: terkirim {$sent} perangkat");
        }

        return $sent;
    }

    /**
     * Kirim ringkasan permohonan pending (Izin & Lupa Lapor) kepada Kepala Sekolah.
     */
    protected function handlePendingApprovals(WebPushService $webPushService, ?string $customMessage): int
    {
        $pendingIzin = PengajuanIzinSakit::where('status', 'pending')->count();
        $pendingLupaLapor = PengajuanLupaLapor::where('status', 'pending')->count();
        $totalPending = $pendingIzin + $pendingLupaLapor;

        if ($totalPending <= 0) {
            $this->line('Tidak ada permohonan izin atau lupa lapor yang pending.');

            return 0;
        }

        $body = $customMessage ?: "Terdapat {$totalPending} permohonan yang menunggu persetujuan Anda ({$pendingIzin} izin, {$pendingLupaLapor} lupa lapor). Klik untuk meninjau.";

        $sent = $webPushService->sendToKepsek([
            'title' => '📋 Ringkasan Permohonan Menunggu Persetujuan',
            'body' => $body,
            'url' => route('kepsek.dashboard'),
        ]);

        if ($sent > 0) {
            $this->line(" → Ringkasan Approval ke Kepsek: terkirim {$sent} perangkat");
        }

        return $sent;
    }
}
