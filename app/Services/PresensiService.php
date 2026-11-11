<?php

namespace App\Services;

use App\Models\JadwalSesi;
use App\Models\Murid;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PresensiService
{
    public function __construct(protected ?PayrollService $payrollService = null)
    {
        $this->payrollService ??= app(PayrollService::class);
    }

    /**
     * Sinkronisasi data presensi terverifikasi hasil persetujuan (Lupa Lapor, Izin/Sakit, atau Admin).
     */
    public function syncApprovedAttendance(
        int $tutorId,
        int|array $muridIds = [],
        string $startDateStr = '',
        ?string $endDateStr = null,
        string $status = 'hadir',
        ?string $jamMulai = null,
        ?string $jamSelesai = null,
        ?string $materi = null,
        int|array $siswaIds = [],
        bool $overwriteHadir = false
    ): int {
        if (empty($muridIds) && ! empty($siswaIds)) {
            $muridIds = $siswaIds;
        }

        $startDate = Carbon::parse($startDateStr ?: now()->toDateString())->startOfDay();
        $endDate = $endDateStr ? Carbon::parse($endDateStr)->startOfDay() : $startDate->copy();
        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy();
        }

        $explicitMuridIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($muridIds) ? $muridIds : [$muridIds]),
            fn (int $id) => $id > 0
        )));

        $hasHonorCols = Schema::hasColumn((new Presensi)->getTable(), 'nominal_honor_snapshot');

        // Pre-fetch seluruh sesi jadwal KBM dalam rentang tanggal untuk mencegah N+1 query
        $sesisByDate = JadwalSesi::where('tutor_id', $tutorId)
            ->whereBetween('tanggal_rencana', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status', '!=', 'dibatalkan')
            ->get()
            ->groupBy(fn (JadwalSesi $s) => Carbon::parse($s->tanggal_rencana)->toDateString());

        $fallbackTutorMurids = null;

        return DB::transaction(function () use (
            $tutorId,
            $explicitMuridIds,
            $startDate,
            $endDate,
            $status,
            $jamMulai,
            $jamSelesai,
            $materi,
            $overwriteHadir,
            $hasHonorCols,
            $sesisByDate,
            &$fallbackTutorMurids
        ) {
            $count = 0;

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $dateStr = $date->toDateString();
                $daySesis = $sesisByDate->get($dateStr, collect());
                $targetMuridIds = $explicitMuridIds;

                if (empty($targetMuridIds)) {
                    $targetMuridIds = $daySesis
                        ->pluck('murid_id')
                        ->filter()
                        ->map(fn ($id) => (int) $id)
                        ->unique()
                        ->values()
                        ->toArray();

                    // Hanya fallback ke seluruh murid bimbingan apabila status adalah izin/sakit
                    // (JANGAN fallback ke seluruh murid jika status === 'hadir' tanpa murid spesifik untuk mencegah inflasi honor)
                    if (empty($targetMuridIds) && in_array($status, ['izin', 'sakit'], true)) {
                        if ($fallbackTutorMurids === null) {
                            $fallbackTutorMurids = Murid::where('tutor_id', $tutorId)
                                ->pluck('id')
                                ->map(fn ($id) => (int) $id)
                                ->toArray();

                            if (empty($fallbackTutorMurids)) {
                                $fallbackTutorMurids = Presensi::where('tutor_id', $tutorId)
                                    ->distinct()
                                    ->pluck('murid_id')
                                    ->filter()
                                    ->map(fn ($id) => (int) $id)
                                    ->toArray();
                            }
                        }

                        $targetMuridIds = $fallbackTutorMurids;
                    }
                }

                if (empty($targetMuridIds)) {
                    continue;
                }

                $muridsMap = Murid::whereIn('id', $targetMuridIds)->get()->keyBy('id');
                $sesiByMurid = $daySesis->keyBy(fn (JadwalSesi $s) => (int) $s->murid_id);

                foreach ($targetMuridIds as $muridId) {
                    $matchedSesi = $sesiByMurid->get((int) $muridId);

                    $existingPresensi = Presensi::where('tutor_id', $tutorId)
                        ->where('murid_id', $muridId)
                        ->whereDate('tgl_presensi', $dateStr)
                        ->lockForUpdate()
                        ->first();

                    // Jangan menimpa presensi hadir aktual (dengan foto kamera asli) ketika memproses izin/sakit rentang tanggal
                    if (
                        $existingPresensi &&
                        ! $overwriteHadir &&
                        $existingPresensi->status === 'hadir' &&
                        in_array($status, ['izin', 'sakit'], true) &&
                        ! empty($existingPresensi->foto_mulai) &&
                        $existingPresensi->foto_mulai !== 'system_approved'
                    ) {
                        continue;
                    }

                    $resolvedJamMulai = $jamMulai ?? $matchedSesi?->jam_masuk_rencana;
                    $resolvedJamSelesai = $jamSelesai ?? $matchedSesi?->jam_pulang_rencana;

                    $updatePayload = [
                        'siswa_id' => $muridId,
                        'jam_mulai' => $resolvedJamMulai,
                        'jam_selesai' => $resolvedJamSelesai,
                        'status' => $status,
                        'keterangan' => $materi,
                    ];

                    if ($matchedSesi) {
                        $updatePayload['jadwal_sesi_id'] = $matchedSesi->id;
                        if ($matchedSesi->kategori_tutorial_id) {
                            $updatePayload['kategori_tutorial_id'] = $matchedSesi->kategori_tutorial_id;
                        }
                    }

                    // Snapshot tarif & kategori tutorial untuk sesi hadir (termasuk lupa lapor yang disetujui)
                    if ($status === 'hadir' && $hasHonorCols && (! $existingPresensi || $existingPresensi->nominal_honor_snapshot === null)) {
                        $muridModel = $muridsMap->get((int) $muridId);
                        $durasiJam = 2.0;
                        if ($resolvedJamMulai && $resolvedJamSelesai) {
                            try {
                                $tM = Carbon::parse($resolvedJamMulai);
                                $tS = Carbon::parse($resolvedJamSelesai);
                                $diffM = (int) $tM->diffInMinutes($tS, false);
                                if ($diffM > 0) {
                                    $durasiJam = round($diffM / 60, 2);
                                }
                            } catch (\Throwable) {
                            }
                        } elseif ($matchedSesi && $matchedSesi->durasi_jam > 0) {
                            $durasiJam = (float) $matchedSesi->durasi_jam;
                        }

                        $honorInfo = $this->payrollService->resolveHonorSesi(
                            'sekolah',
                            $durasiJam,
                            $muridModel,
                            false,
                            isset($updatePayload['kategori_tutorial_id']) ? (int) $updatePayload['kategori_tutorial_id'] : null
                        );

                        $updatePayload['kategori_tutorial_id'] = $honorInfo['kategori_tutorial_id'] ?? ($updatePayload['kategori_tutorial_id'] ?? null);
                        $updatePayload['durasi_pilihan'] = $durasiJam;
                        $updatePayload['nominal_honor_snapshot'] = $honorInfo['nominal_honor'];
                        $updatePayload['is_flat_pertemuan_snapshot'] = $honorInfo['is_flat_pertemuan'];
                    }

                    if ($existingPresensi) {
                        $existingPresensi->update($updatePayload);
                        $presensi = $existingPresensi;
                    } else {
                        $presensi = Presensi::create(array_merge([
                            'tutor_id' => $tutorId,
                            'murid_id' => $muridId,
                            'tgl_presensi' => $dateStr,
                        ], $updatePayload));
                    }

                    // Pastikan foto_selesai tidak null agar tidak dianggap sesi unclosed
                    if (empty($presensi->foto_selesai)) {
                        $presensi->foto_selesai = $presensi->foto_mulai ?: 'system_approved';
                        $presensi->save();
                    }

                    // Sinkronisasi status sesi KBM terkait jika ada
                    if ($status === 'hadir') {
                        JadwalSesi::where('tutor_id', $tutorId)
                            ->where('murid_id', $muridId)
                            ->whereDate('tanggal_rencana', $dateStr)
                            ->where('status', '!=', 'dibatalkan')
                            ->update([
                                'status' => 'selesai',
                                'presensi_id' => $presensi->id,
                            ]);
                    }

                    $count++;
                }
            }

            return $count;
        });
    }
}
