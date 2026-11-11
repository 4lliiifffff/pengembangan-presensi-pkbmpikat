<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Penjadwalan Notifikasi & Pengingat Otomatis PKBM PIKAT ──

// 1. Pengingat Pagi Hari (06:30 WIB): Jadwal Mengajar Tutor, Sesi Belajar Murid, & Shift Magang
Schedule::command('presensi:send-reminder --type=morning --role=all')
    ->dailyAt('06:30')
    ->timezone('Asia/Jakarta');

// 2. Pengingat Presensi Mendatang (Setiap 15 menit antara jam 07:00 - 18:00 WIB, target 15-30 menit sebelum sesi)
Schedule::command('presensi:send-reminder --type=upcoming --role=all')
    ->everyFifteenMinutes()
    ->between('07:00', '18:00')
    ->timezone('Asia/Jakarta');

// 3. Peringatan Waktu Presensi Terlambat (Setiap 15 menit antara jam 07:15 - 18:15 WIB, batas toleransi lewat)
Schedule::command('presensi:send-reminder --type=late-warning --role=all')
    ->everyFifteenMinutes()
    ->between('07:15', '18:15')
    ->timezone('Asia/Jakarta');

// 4. Pengingat Clock-Out / Presensi Pulang Reguler (Setiap 30 menit antara jam 09:00 - 18:00 WIB)
Schedule::command('presensi:send-reminder --type=clockout')
    ->everyThirtyMinutes()
    ->between('09:00', '18:00')
    ->timezone('Asia/Jakarta');

// 5. Peringatan Presensi Pulang Terlewat / Overdue (Setiap 30 menit antara jam 10:00 - 19:00 WIB)
Schedule::command('presensi:send-reminder --type=clockout-overdue --role=all')
    ->everyThirtyMinutes()
    ->between('10:00', '19:00')
    ->timezone('Asia/Jakarta');

// 6. Rekapitulasi Keterlambatan Harian ke Manajemen (11:30 & 16:30 WIB)
Schedule::command('presensi:send-reminder --type=late-summary')
    ->dailyAt('11:30')
    ->timezone('Asia/Jakarta');

Schedule::command('presensi:send-reminder --type=late-summary')
    ->dailyAt('16:30')
    ->timezone('Asia/Jakarta');

// 7. Ringkasan Permohonan Izin & Lupa Lapor Menunggu Persetujuan Kepala Sekolah (16:00 WIB)
Schedule::command('presensi:send-reminder --type=pending-approvals')
    ->dailyAt('16:00')
    ->timezone('Asia/Jakarta');

// 8. Auto-Generate Jadwal Sesi KBM 4 Minggu ke Depan dari Master Rutin (Setiap Minggu 23:00 WIB)
Schedule::command('jadwal:generate-sesi --weeks=4')
    ->weeklyOn(0, '23:00')
    ->timezone('Asia/Jakarta');

// 9. Resolusi Status Kehadiran Harian: Tandai Sesi KBM Terlewat Tanpa Presensi/Izin Menjadi Alpha (Setiap Hari 23:30 WIB)
Schedule::command('presensi:resolve-daily-status')
    ->dailyAt('23:30')
    ->timezone('Asia/Jakarta');
