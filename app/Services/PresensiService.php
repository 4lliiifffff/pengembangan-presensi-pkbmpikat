<?php

namespace App\Services;

use App\Models\JadwalSesi;
use App\Models\Murid;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PresensiService
{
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
        int|array $siswaIds = []
    ): int {
        if (empty($muridIds) && ! empty($siswaIds)) {
            $muridIds = $siswaIds;
        }

        $startDate = Carbon::parse($startDateStr ?: now()->toDateString());
        $endDate = $endDateStr ? Carbon::parse($endDateStr) : $startDate->copy();

        $explicitMuridIds = array_values(array_filter(
            is_array($muridIds) ? $muridIds : [$muridIds],
            fn ($id) => (int) $id > 0
        ));

        return DB::transaction(function () use (
            $tutorId,
            $explicitMuridIds,
            $startDate,
            $endDate,
            $status,
            $jamMulai,
            $jamSelesai,
            $materi
        ) {
            $count = 0;

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $dateStr = $date->toDateString();
                $targetMuridIds = $explicitMuridIds;

                if (empty($targetMuridIds)) {
                    $targetMuridIds = JadwalSesi::where('tutor_id', $tutorId)
                        ->whereDate('tanggal_rencana', $dateStr)
                        ->where('status', '!=', 'dibatalkan')
                        ->pluck('murid_id')
                        ->filter()
                        ->unique()
                        ->values()
                        ->toArray();

                    if (empty($targetMuridIds)) {
                        $targetMuridIds = Murid::where('tutor_id', $tutorId)
                            ->pluck('id')
                            ->toArray();
                    }

                    if (empty($targetMuridIds)) {
                        $targetMuridIds = Presensi::where('tutor_id', $tutorId)
                            ->distinct()
                            ->pluck('murid_id')
                            ->filter()
                            ->toArray();
                    }
                }

                foreach ($targetMuridIds as $muridId) {
                    $matchedSesi = JadwalSesi::where('tutor_id', $tutorId)
                        ->where('murid_id', $muridId)
                        ->whereDate('tanggal_rencana', $dateStr)
                        ->where('status', '!=', 'dibatalkan')
                        ->first();

                    $updatePayload = [
                        'siswa_id' => $muridId,
                        'jam_mulai' => $jamMulai ?? $matchedSesi?->jam_masuk_rencana,
                        'jam_selesai' => $jamSelesai ?? $matchedSesi?->jam_pulang_rencana,
                        'status' => $status,
                        'keterangan' => $materi,
                    ];

                    if ($matchedSesi) {
                        $updatePayload['jadwal_sesi_id'] = $matchedSesi->id;
                        if ($matchedSesi->kategori_tutorial_id) {
                            $updatePayload['kategori_tutorial_id'] = $matchedSesi->kategori_tutorial_id;
                        }
                    }

                    $presensi = Presensi::updateOrCreate(
                        [
                            'tutor_id' => $tutorId,
                            'murid_id' => $muridId,
                            'tgl_presensi' => $dateStr,
                        ],
                        $updatePayload
                    );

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
