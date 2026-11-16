<?php

namespace App\Services;

use App\Models\JadwalSesi;
use App\Models\Murid;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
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
        bool $overwriteHadir = false,
        ?int $pengajuanIzinSakitId = null,
        ?int $pengajuanLupaLaporId = null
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

        $presensiTable = (new Presensi)->getTable();
        $hasHonorCols = Schema::hasColumn($presensiTable, 'nominal_honor_snapshot');
        $hasIzinRefCol = Schema::hasColumn($presensiTable, 'pengajuan_izin_sakit_id');
        $hasLupaRefCol = Schema::hasColumn($presensiTable, 'pengajuan_lupa_lapor_id');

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
            $pengajuanIzinSakitId,
            $pengajuanLupaLaporId,
            $hasHonorCols,
            $hasIzinRefCol,
            $hasLupaRefCol,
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

                    if ($hasIzinRefCol && $pengajuanIzinSakitId !== null) {
                        $updatePayload['pengajuan_izin_sakit_id'] = $pengajuanIzinSakitId;
                    }

                    if ($hasLupaRefCol && $pengajuanLupaLaporId !== null) {
                        $updatePayload['pengajuan_lupa_lapor_id'] = $pengajuanLupaLaporId;
                    }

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

    /**
     * Revert/batalkan data presensi hasil sinkronisasi ketika pengajuan izin/sakit yang sudah disetujui dihapus.
     */
    public function revertApprovedPengajuanIzin(PengajuanIzinSakit $pengajuan): int
    {
        if (! in_array($pengajuan->status, ['disetujui', 'approved'], true)) {
            return 0;
        }

        $presensiTable = (new Presensi)->getTable();
        $hasIzinRefCol = Schema::hasColumn($presensiTable, 'pengajuan_izin_sakit_id');

        return DB::transaction(function () use ($pengajuan, $hasIzinRefCol) {
            $presensis = collect();

            if ($hasIzinRefCol) {
                $presensis = Presensi::where('pengajuan_izin_sakit_id', $pengajuan->id)
                    ->lockForUpdate()
                    ->get();
            }

            // Fallback untuk data lama yang disetujui sebelum kolom referensi ditambahkan
            if ($presensis->isEmpty() && $pengajuan->tutor_id) {
                $startDate = Carbon::parse($pengajuan->tgl_mulai)->toDateString();
                $endDate = Carbon::parse($pengajuan->tgl_selesai ?: $pengajuan->tgl_mulai)->toDateString();

                $presensis = Presensi::where('tutor_id', $pengajuan->tutor_id)
                    ->whereBetween('tgl_presensi', [$startDate, $endDate])
                    ->where('status', $pengajuan->jenis)
                    ->where(function ($q) {
                        $q->whereNull('foto_mulai')
                            ->orWhere('foto_mulai', 'system_approved');
                    })
                    ->lockForUpdate()
                    ->get();
            }

            $revertedCount = 0;

            foreach ($presensis as $presensi) {
                $this->revertSinglePresensi($presensi);
                $revertedCount++;
            }

            return $revertedCount;
        });
    }

    /**
     * Sinkronisasi presensi_karyawan untuk pengajuan izin/sakit milik peserta magang.
     *
     * Membuat/memperbarui satu baris presensi harian berstatus `izin`/`sakit`
     * tanpa menimpa presensi `hadir` yang memiliki foto kamera asli.
     */
    public function syncApprovedKaryawanIzin(PengajuanIzinSakit $pengajuan): int
    {
        if (! $pengajuan->is_magang || ! $pengajuan->user_id) {
            return 0;
        }

        $pkTable = (new PresensiKaryawan)->getTable();
        $hasIzinRefCol = Schema::hasColumn($pkTable, 'pengajuan_izin_sakit_id');

        $startDate = Carbon::parse($pengajuan->tgl_mulai)->startOfDay();
        $endDate = Carbon::parse($pengajuan->tgl_selesai ?: $pengajuan->tgl_mulai)->startOfDay();
        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy();
        }

        return DB::transaction(function () use ($pengajuan, $hasIzinRefCol, $startDate, $endDate) {
            $count = 0;

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $dateStr = $date->toDateString();

                $presensi = PresensiKaryawan::where('user_id', $pengajuan->user_id)
                    ->whereDate('tgl_presensi', $dateStr)
                    ->lockForUpdate()
                    ->first();

                // Jangan menimpa presensi hadir aktual (foto kamera asli)
                if (
                    $presensi &&
                    $presensi->status === 'hadir' &&
                    ! empty($presensi->foto_mulai) &&
                    $presensi->foto_mulai !== 'system_approved' &&
                    ! empty($presensi->jam_selesai)
                ) {
                    continue;
                }

                if (! $presensi) {
                    $presensi = new PresensiKaryawan([
                        'user_id' => $pengajuan->user_id,
                        'tgl_presensi' => $dateStr,
                    ]);
                }

                $presensi->status = $pengajuan->jenis;
                $presensi->status_kehadiran = $pengajuan->jenis === 'sakit' ? 'S' : 'I';
                $presensi->is_wfh = false;
                $presensi->catatan_wfh = null;
                $presensi->shift_nama = null;
                $presensi->menit_keterlambatan = 0;

                if ($hasIzinRefCol) {
                    $presensi->pengajuan_izin_sakit_id = $pengajuan->id;
                }

                $presensi->save();
                $count++;
            }

            return $count;
        });
    }

    /**
     * Revert presensi_karyawan hasil persetujuan izin/sakit magang.
     */
    public function revertApprovedKaryawanIzin(PengajuanIzinSakit $pengajuan): int
    {
        if (! $pengajuan->is_magang || ! $pengajuan->user_id) {
            return 0;
        }

        $pkTable = (new PresensiKaryawan)->getTable();
        $hasIzinRefCol = Schema::hasColumn($pkTable, 'pengajuan_izin_sakit_id');

        return DB::transaction(function () use ($pengajuan, $hasIzinRefCol) {
            $records = collect();

            if ($hasIzinRefCol) {
                $records = PresensiKaryawan::where('pengajuan_izin_sakit_id', $pengajuan->id)
                    ->lockForUpdate()
                    ->get();
            }

            if ($records->isEmpty()) {
                $startDate = Carbon::parse($pengajuan->tgl_mulai)->toDateString();
                $endDate = Carbon::parse($pengajuan->tgl_selesai ?: $pengajuan->tgl_mulai)->toDateString();

                $records = PresensiKaryawan::where('user_id', $pengajuan->user_id)
                    ->whereBetween('tgl_presensi', [$startDate, $endDate])
                    ->where('status', $pengajuan->jenis)
                    ->lockForUpdate()
                    ->get();
            }

            $count = 0;

            foreach ($records as $record) {
                $hasRealCheckIn = ! empty($record->foto_mulai) && $record->foto_mulai !== 'system_approved';

                if ($hasRealCheckIn) {
                    $record->status = 'hadir';
                    if ($hasIzinRefCol) {
                        $record->pengajuan_izin_sakit_id = null;
                    }
                    $record->save();
                } else {
                    $record->delete();
                }

                $count++;
            }

            return $count;
        });
    }

    /**
     * Terapkan efek persetujuan pengajuan izin/sakit sesuai role pemohon.
     */
    public function applyApprovedPengajuanIzin(PengajuanIzinSakit $pengajuan): int
    {
        if ($pengajuan->is_magang) {
            return $this->syncApprovedKaryawanIzin($pengajuan);
        }

        return $this->syncApprovedAttendance(
            tutorId: (int) $pengajuan->tutor_id,
            muridIds: [],
            startDateStr: $pengajuan->tgl_mulai,
            endDateStr: $pengajuan->tgl_selesai,
            status: $pengajuan->jenis,
            pengajuanIzinSakitId: $pengajuan->id
        );
    }

    /**
     * Revert efek pengajuan izin/sakit yang sudah disetujui sesuai role pemohon.
     */
    public function revertApprovedPengajuanIzinByRole(PengajuanIzinSakit $pengajuan): int
    {
        if ($pengajuan->is_magang) {
            return $this->revertApprovedKaryawanIzin($pengajuan);
        }

        return $this->revertApprovedPengajuanIzin($pengajuan);
    }

    /**
     * Revert/batalkan data presensi hasil sinkronisasi ketika pengajuan lupa lapor yang sudah disetujui dihapus.
     */
    public function revertApprovedPengajuanLupaLapor(PengajuanLupaLapor $pengajuan): int
    {
        if (! in_array($pengajuan->status, ['disetujui', 'approved'], true)) {
            return 0;
        }

        return DB::transaction(function () use ($pengajuan) {
            $revertedCount = 0;

            if ($pengajuan->role === 'magang' || ! $pengajuan->tutor_id) {
                $pkTable = (new PresensiKaryawan)->getTable();
                $hasLupaRefCol = Schema::hasColumn($pkTable, 'pengajuan_lupa_lapor_id');

                $pkRecords = collect();
                if ($hasLupaRefCol) {
                    $pkRecords = PresensiKaryawan::where('pengajuan_lupa_lapor_id', $pengajuan->id)
                        ->lockForUpdate()
                        ->get();
                }

                if ($pkRecords->isEmpty() && $pengajuan->user_id && $pengajuan->tanggal) {
                    $pkRecords = PresensiKaryawan::where('user_id', $pengajuan->user_id)
                        ->whereDate('tgl_presensi', Carbon::parse($pengajuan->tanggal)->toDateString())
                        ->lockForUpdate()
                        ->get();
                }

                foreach ($pkRecords as $pk) {
                    $hasRealCheckIn = ! empty($pk->foto_mulai) && $pk->foto_mulai !== 'system_approved';

                    if ($hasRealCheckIn) {
                        $pk->jam_selesai = null;
                        $pk->foto_selesai = null;
                        $pk->status = 'proses';
                        if (Schema::hasColumn($pk->getTable(), 'pengajuan_lupa_lapor_id')) {
                            $pk->pengajuan_lupa_lapor_id = null;
                        }
                        $pk->save();
                    } else {
                        $pk->delete();
                    }

                    $revertedCount++;
                }

                return $revertedCount;
            }

            $presensiTable = (new Presensi)->getTable();
            $hasLupaRefCol = Schema::hasColumn($presensiTable, 'pengajuan_lupa_lapor_id');

            $presensis = collect();
            if ($hasLupaRefCol) {
                $presensis = Presensi::where('pengajuan_lupa_lapor_id', $pengajuan->id)
                    ->lockForUpdate()
                    ->get();
            }

            if ($presensis->isEmpty() && $pengajuan->tutor_id && $pengajuan->tanggal) {
                $query = Presensi::where('tutor_id', $pengajuan->tutor_id)
                    ->whereDate('tgl_presensi', Carbon::parse($pengajuan->tanggal)->toDateString());

                $muridId = (int) ($pengajuan->murid_id ?: $pengajuan->siswa_id);
                if ($muridId > 0) {
                    $query->where('murid_id', $muridId);
                }

                $presensis = $query->lockForUpdate()->get();
            }

            foreach ($presensis as $presensi) {
                $this->revertSinglePresensi($presensi);
                $revertedCount++;
            }

            return $revertedCount;
        });
    }

    /**
     * Revert satu baris Presensi tutor beserta status JadwalSesi terkait dengan aman terhadap riwayat.
     */
    protected function revertSinglePresensi(Presensi $presensi): void
    {
        $hasRealCheckIn = ! empty($presensi->foto_mulai) && $presensi->foto_mulai !== 'system_approved';
        $dateStr = $presensi->tgl_presensi instanceof Carbon
            ? $presensi->tgl_presensi->toDateString()
            : substr((string) $presensi->tgl_presensi, 0, 10);

        $sesiQuery = JadwalSesi::where('status', '!=', 'dibatalkan')
            ->where(function ($q) use ($presensi, $dateStr) {
                $q->where('presensi_id', $presensi->id);
                if ($presensi->jadwal_sesi_id) {
                    $q->orWhere('id', $presensi->jadwal_sesi_id);
                }
                if ($presensi->tutor_id && $presensi->murid_id && $dateStr) {
                    $q->orWhere(function ($sub) use ($presensi, $dateStr) {
                        $sub->where('tutor_id', $presensi->tutor_id)
                            ->where('murid_id', $presensi->murid_id)
                            ->whereDate('tanggal_rencana', $dateStr);
                    });
                }
            });

        if ($hasRealCheckIn) {
            // Sesi memiliki clock-in kamera asli sebelumnya -> kembalikan ke kondisi berjalan (unclosed)
            $presensi->jam_selesai = null;
            $presensi->foto_selesai = null;
            $presensi->status = 'hadir';
            if (Schema::hasColumn($presensi->getTable(), 'pengajuan_izin_sakit_id')) {
                $presensi->pengajuan_izin_sakit_id = null;
            }
            if (Schema::hasColumn($presensi->getTable(), 'pengajuan_lupa_lapor_id')) {
                $presensi->pengajuan_lupa_lapor_id = null;
            }
            $presensi->save();

            $sesiQuery->update([
                'status' => 'berlangsung',
                'presensi_id' => $presensi->id,
            ]);
        } else {
            // Sesi murni dibuat oleh sistem saat persetujuan -> kembalikan jadwal_sesi ke terjadwal & hapus presensi
            $sesiQuery->update([
                'status' => 'terjadwal',
                'presensi_id' => null,
            ]);

            $presensi->delete();
        }
    }
}
