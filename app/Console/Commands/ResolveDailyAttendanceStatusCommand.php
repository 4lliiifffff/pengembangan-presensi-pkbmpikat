<?php

namespace App\Console\Commands;

use App\Models\JadwalSesi;
use App\Models\PengajuanIzinSakit;
use App\Models\PengaturanPresensi;
use App\Models\Presensi;
use App\Models\PresensiMandiriMurid;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ResolveDailyAttendanceStatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'presensi:resolve-daily-status
                            {--date= : Batas tanggal evaluasi (default: hari ini WIB)}
                            {--tolerance= : Override toleransi menit setelah jam pulang rencana}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tandai jadwal_sesi yang sudah terlewat tanpa presensi dan tanpa izin disetujui menjadi alpha pada status_kehadiran_murid secara idempotent';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $tz = 'Asia/Jakarta';
        $now = Carbon::now($tz);
        $targetDate = $this->option('date')
            ? Carbon::parse((string) $this->option('date'), $tz)->toDateString()
            : $now->toDateString();

        $policy = PengaturanPresensi::getSettings();
        $toleranceMinutes = $this->option('tolerance') !== null && $this->option('tolerance') !== ''
            ? (int) $this->option('tolerance')
            : (int) ($policy['tolerance_minutes'] ?? 30);

        $candidates = JadwalSesi::query()
            ->where('status', 'terjadwal')
            ->whereDate('tanggal_rencana', '<=', $targetDate)
            ->whereNull('presensi_murid_id')
            ->where(function ($q) {
                $q->whereNull('status_kehadiran_murid')
                    ->orWhere('status_kehadiran_murid', 'belum_presensi');
            })
            ->orderBy('tanggal_rencana')
            ->orderBy('jam_pulang_rencana')
            ->get();

        $resolvedCount = 0;
        $skippedCount = 0;

        foreach ($candidates as $sesi) {
            $sesiDate = $sesi->tanggal_rencana instanceof \DateTimeInterface
                ? $sesi->tanggal_rencana->format('Y-m-d')
                : substr((string) $sesi->tanggal_rencana, 0, 10);

            if ($sesiDate > $targetDate) {
                $skippedCount++;

                continue;
            }

            if ($sesiDate === $now->toDateString()) {
                $jamPulangStr = substr((string) ($sesi->jam_pulang_rencana ?: '23:59'), 0, 5);
                $deadline = Carbon::createFromFormat('Y-m-d H:i', $sesiDate.' '.$jamPulangStr, $tz)
                    ->addMinutes($toleranceMinutes);

                if ($now->lte($deadline)) {
                    $skippedCount++;

                    continue;
                }
            }

            $muridId = (int) ($sesi->murid_id ?: $sesi->siswa_id);
            $tutorId = (int) $sesi->tutor_id;

            // Cek presensi mandiri murid pada tanggal sesi
            $hasPresensiMandiri = $muridId > 0 && PresensiMandiriMurid::query()
                ->where('murid_id', $muridId)
                ->whereDate('tgl_presensi', $sesiDate)
                ->exists();

            if ($hasPresensiMandiri) {
                $skippedCount++;

                continue;
            }

            // Cek presensi KBM tutor (hadir / izin / sakit) yang terhubung ke sesi atau murid pada tanggal sesi
            $hasPresensiKbm = $sesi->presensi_id !== null || ($muridId > 0 && Presensi::query()
                ->where('murid_id', $muridId)
                ->whereDate('tgl_presensi', $sesiDate)
                ->whereIn('status', ['hadir', 'izin', 'sakit'])
                ->exists());

            if ($hasPresensiKbm) {
                $skippedCount++;

                continue;
            }

            // Cek pengajuan izin/sakit yang sudah disetujui untuk tutor pada tanggal sesi
            $hasApprovedIzin = $tutorId > 0 && PengajuanIzinSakit::query()
                ->where('tutor_id', $tutorId)
                ->where('status', 'disetujui')
                ->whereDate('tgl_mulai', '<=', $sesiDate)
                ->whereDate('tgl_selesai', '>=', $sesiDate)
                ->exists();

            if ($hasApprovedIzin) {
                $skippedCount++;

                continue;
            }

            $sesi->update([
                'status_kehadiran_murid' => 'alpha',
            ]);

            $resolvedCount++;
        }

        $message = "Resolusi status harian selesai [Tanggal: {$targetDate}, Toleransi: {$toleranceMinutes}m]: {$resolvedCount} sesi ditandai alpha, {$skippedCount} sesi dilewati.";

        $this->info($message);
        Log::info($message, [
            'target_date' => $targetDate,
            'tolerance_minutes' => $toleranceMinutes,
            'resolved_alpha_count' => $resolvedCount,
            'skipped_count' => $skippedCount,
        ]);

        return self::SUCCESS;
    }
}
