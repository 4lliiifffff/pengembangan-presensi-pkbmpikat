<?php

namespace App\Services;

use App\Models\JadwalSesi;
use App\Models\JenjangPaket;
use App\Models\Magang;
use App\Models\Murid;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\PengaturanPresensi;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\PresensiMandiriMurid;
use App\Models\Siswa;
use App\Models\Tutor;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class LaporanPresensiService
{
    /**
     * Dapatkan data lengkap laporan presensi Tutor & KBM.
     */
    public function getLaporanTutorData(array $filters, bool $summaryOnly = false): array
    {
        $startDate = Carbon::parse($filters['start_date'] ?? Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString())->startOfDay();
        $endDate = Carbon::parse($filters['end_date'] ?? Carbon::now('Asia/Jakarta')->endOfDay()->toDateString())->endOfDay();

        $tutorId = $filters['tutor_id'] ?? null;
        $muridId = $filters['murid_id'] ?? ($filters['siswa_id'] ?? null);
        $statusFilter = $filters['status'] ?? null;
        $modaFilter = $filters['moda_pembelajaran'] ?? null;
        $lokasiId = $filters['lokasi_presensi_id'] ?? null;
        $jenjangId = $filters['jenjang_paket_id'] ?? null;
        $kelasId = $filters['kelas_id'] ?? null;

        if ($summaryOnly) {
            $countQuery = Presensi::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);
            if ($tutorId) {
                $countQuery->where('tutor_id', $tutorId);
            }
            if ($muridId) {
                $countQuery->where('murid_id', $muridId);
            }
            if ($modaFilter) {
                $countQuery->where('moda_pembelajaran', $modaFilter);
            }
            if ($lokasiId) {
                $countQuery->where('lokasi_presensi_id', $lokasiId);
            }
            if ($kelasId) {
                $countQuery->whereHas('murid', fn ($q) => $q->where('kelas_id', $kelasId));
            }
            if ($jenjangId) {
                $countQuery->whereHas('murid.relKelas', fn ($q) => $q->where('jenjang_paket_id', $jenjangId));
            }
            if ($statusFilter) {
                if ($statusFilter === 'hadir') {
                    $countQuery->where('status', 'hadir')->whereNotNull('foto_selesai');
                } elseif ($statusFilter === 'proses') {
                    $countQuery->whereNotNull('foto_mulai')->whereNull('foto_selesai');
                } elseif ($statusFilter === 'izin') {
                    $countQuery->whereIn('status', ['izin', 'sakit']);
                } elseif ($statusFilter === 'alpha') {
                    $countQuery->where('status', 'alpha');
                }
            }

            // Ringkasan tetap menghitung seluruh metrik (card global selalu tampil, bukan hanya tab aktif)
            $rows = (clone $countQuery)->get(['status', 'jam_mulai', 'jam_selesai', 'nominal_honor_snapshot']);

            $totalHadir = 0;
            $totalProses = 0;
            $totalIzin = 0;
            $totalAlpha = 0;
            $totalJamKbmMenit = 0;
            $totalHonorEstimasi = 0.0;

            foreach ($rows as $p) {
                $st = strtolower((string) $p->status);
                if ($st === 'hadir' && $p->jam_selesai) {
                    $totalHadir++;
                }
                if ($p->jam_mulai && ! $p->jam_selesai) {
                    $totalProses++;
                }
                if (in_array($st, ['izin', 'sakit'], true)) {
                    $totalIzin++;
                }
                if ($st === 'alpha') {
                    $totalAlpha++;
                }
                if ($p->jam_mulai && $p->jam_selesai) {
                    try {
                        $m = Carbon::parse($p->jam_mulai);
                        $s = Carbon::parse($p->jam_selesai);
                        if ($s->gt($m)) {
                            $totalJamKbmMenit += $m->diffInMinutes($s);
                        }
                    } catch (\Throwable) {
                    }
                }
                if ($p->nominal_honor_snapshot) {
                    $totalHonorEstimasi += (float) $p->nominal_honor_snapshot;
                }
            }

            return [
                'totalSesi' => $rows->count(),
                'totalHadir' => $totalHadir,
                'totalProses' => $totalProses,
                'totalIzin' => $totalIzin,
                'totalAlpha' => $totalAlpha,
                'totalJamKbm' => round($totalJamKbmMenit / 60, 1),
                'totalHonorEstimasi' => round($totalHonorEstimasi, 0),
                'records' => collect(),
            ];
        }

        $query = Presensi::with(['tutor.user', 'murid.relKelas.masterJenjang', 'lokasiPresensi', 'kategoriTutorial'])
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($tutorId) {
            $query->where('tutor_id', $tutorId);
        }
        if ($muridId) {
            $query->where('murid_id', $muridId);
        }
        if ($modaFilter) {
            $query->where('moda_pembelajaran', $modaFilter);
        }
        if ($lokasiId) {
            $query->where('lokasi_presensi_id', $lokasiId);
        }
        if ($kelasId) {
            $query->whereHas('murid', fn ($q) => $q->where('kelas_id', $kelasId));
        }
        if ($jenjangId) {
            $query->whereHas('murid.relKelas', fn ($q) => $q->where('jenjang_paket_id', $jenjangId));
        }

        if ($statusFilter) {
            if ($statusFilter === 'hadir') {
                $query->where('status', 'hadir')->whereNotNull('foto_selesai');
            } elseif ($statusFilter === 'proses') {
                $query->whereNotNull('foto_mulai')->whereNull('foto_selesai');
            } elseif ($statusFilter === 'izin') {
                $query->whereIn('status', ['izin', 'sakit']);
            } elseif ($statusFilter === 'alpha') {
                $query->where('status', 'alpha');
            }
        }

        $allRecords = (clone $query)->orderByDesc('tgl_presensi')->orderByDesc('jam_mulai')->get();

        $totalSesi = $allRecords->count();
        $totalHadir = $allRecords->where('status', 'hadir')->whereNotNull('jam_selesai')->count();
        $totalProses = $allRecords->whereNotNull('jam_mulai')->whereNull('jam_selesai')->count();
        $totalIzin = $allRecords->whereIn('status', ['izin', 'sakit'])->count();
        $totalAlpha = $allRecords->where('status', 'alpha')->count();

        $totalJamKbmMenit = 0;
        $totalHonorEstimasi = 0;

        foreach ($allRecords as $p) {
            if ($p->jam_mulai && $p->jam_selesai) {
                try {
                    $m = Carbon::parse($p->jam_mulai);
                    $s = Carbon::parse($p->jam_selesai);
                    if ($s->gt($m)) {
                        $totalJamKbmMenit += $m->diffInMinutes($s);
                    }
                } catch (\Throwable) {
                }
            }

            if ($p->nominal_honor_snapshot) {
                $totalHonorEstimasi += (float) $p->nominal_honor_snapshot;
            }
        }

        $totalJamKbm = round($totalJamKbmMenit / 60, 1);

        return [
            'records' => $allRecords,
            'totalSesi' => $totalSesi,
            'totalHadir' => $totalHadir,
            'totalProses' => $totalProses,
            'totalIzin' => $totalIzin,
            'totalAlpha' => $totalAlpha,
            'totalJamKbm' => $totalJamKbm,
            'totalHonorEstimasi' => $totalHonorEstimasi,
        ];
    }

    /**
     * Dapatkan data lengkap laporan presensi mandiri Murid.
     */
    public function getLaporanMuridData(array $filters, bool $summaryOnly = false): array
    {
        $startDate = Carbon::parse($filters['start_date'] ?? Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString())->startOfDay();
        $endDate = Carbon::parse($filters['end_date'] ?? Carbon::now('Asia/Jakarta')->endOfDay()->toDateString())->endOfDay();

        $muridId = $filters['murid_id'] ?? ($filters['siswa_id'] ?? null);
        $kelasId = $filters['kelas_id'] ?? null;
        $jenjangId = $filters['jenjang_paket_id'] ?? null;
        $statusFilter = $filters['status'] ?? null;
        $lokasiId = $filters['lokasi_presensi_id'] ?? null;

        if ($summaryOnly) {
            $countQuery = PresensiMandiriMurid::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);
            if ($muridId) {
                $countQuery->where('murid_id', $muridId);
            }
            if ($kelasId) {
                $countQuery->whereHas('murid', fn ($q) => $q->where('kelas_id', $kelasId));
            }
            if ($jenjangId) {
                $countQuery->whereHas('murid.relKelas', fn ($q) => $q->where('jenjang_paket_id', $jenjangId));
            }
            if ($lokasiId) {
                $countQuery->where('lokasi_presensi_id', $lokasiId);
            }
            if ($statusFilter) {
                if ($statusFilter === 'hadir') {
                    $countQuery->where('status', 'hadir');
                } elseif ($statusFilter === 'terlambat') {
                    $countQuery->where('status_kehadiran', 'terlambat');
                } elseif (in_array($statusFilter, ['izin', 'sakit', 'alpha'])) {
                    $countQuery->where('status', $statusFilter);
                }
            }

            // Ringkasan tetap menghitung seluruh metrik untuk card global
            $rows = (clone $countQuery)->get(['status', 'status_kehadiran']);

            return [
                'records' => collect(),
                'totalPresensi' => $rows->count(),
                'totalHadir' => $rows->where('status', 'hadir')->count(),
                'totalTerlambat' => $rows->where('status_kehadiran', 'terlambat')->count(),
                'totalIzin' => $rows->where('status', 'izin')->count(),
                'totalSakit' => $rows->where('status', 'sakit')->count(),
                'totalAlpha' => $rows->where('status', 'alpha')->count(),
            ];
        }

        $query = PresensiMandiriMurid::with(['murid.relKelas.masterJenjang', 'lokasiPresensi'])
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($muridId) {
            $query->where('murid_id', $muridId);
        }
        if ($kelasId) {
            $query->whereHas('murid', fn ($q) => $q->where('kelas_id', $kelasId));
        }
        if ($jenjangId) {
            $query->whereHas('murid.relKelas', fn ($q) => $q->where('jenjang_paket_id', $jenjangId));
        }
        if ($lokasiId) {
            $query->where('lokasi_presensi_id', $lokasiId);
        }
        if ($statusFilter) {
            if ($statusFilter === 'hadir') {
                $query->where('status', 'hadir');
            } elseif ($statusFilter === 'terlambat') {
                $query->where('status_kehadiran', 'terlambat');
            } elseif (in_array($statusFilter, ['izin', 'sakit', 'alpha'])) {
                $query->where('status', $statusFilter);
            }
        }

        $allRecords = (clone $query)->orderByDesc('tgl_presensi')->orderByDesc('jam_masuk')->get();

        $totalPresensi = $allRecords->count();
        $totalHadir = $allRecords->where('status', 'hadir')->count();
        $totalTerlambat = $allRecords->where('status_kehadiran', 'terlambat')->count();
        $totalIzin = $allRecords->where('status', 'izin')->count();
        $totalSakit = $allRecords->where('status', 'sakit')->count();
        $totalAlpha = $allRecords->where('status', 'alpha')->count();

        return [
            'records' => $allRecords,
            'totalPresensi' => $totalPresensi,
            'totalHadir' => $totalHadir,
            'totalTerlambat' => $totalTerlambat,
            'totalIzin' => $totalIzin,
            'totalSakit' => $totalSakit,
            'totalAlpha' => $totalAlpha,
        ];
    }

    /** Alias untuk backward compatibility */
    public function getLaporanSiswaData(array $filters, bool $summaryOnly = false): array
    {
        return $this->getLaporanMuridData($filters, $summaryOnly);
    }

    /**
     * Dapatkan data presensi Karyawan, Admin & Kepala Sekolah.
     */
    public function getLaporanPegawaiData(array $filters, bool $summaryOnly = false): array
    {
        $startDate = Carbon::parse($filters['start_date'] ?? Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString())->startOfDay();
        $endDate = Carbon::parse($filters['end_date'] ?? Carbon::now('Asia/Jakarta')->endOfDay()->toDateString())->endOfDay();

        $userId = $filters['user_id'] ?? null;
        $roleFilter = $filters['role'] ?? null;
        $lokasiId = $filters['lokasi_presensi_id'] ?? null;

        if ($summaryOnly) {
            $countQuery = PresensiKaryawan::whereHas('user', function ($q) use ($roleFilter) {
                if ($roleFilter) {
                    $q->where('role', $roleFilter);
                } else {
                    $q->whereIn('role', ['admin', 'kepala_sekolah', 'karyawan']);
                }
            })->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($userId) {
                $countQuery->where('user_id', $userId);
            }
            if ($lokasiId) {
                $countQuery->where('lokasi_presensi_id', $lokasiId);
            }

            // Ringkasan tetap menghitung seluruh metrik untuk card global
            $rows = (clone $countQuery)->get(['jam_mulai', 'jam_selesai']);

            return [
                'records' => collect(),
                'totalPresensi' => $rows->count(),
                'totalHadir' => $rows->whereNotNull('jam_selesai')->count(),
                'totalProses' => $rows->whereNotNull('jam_mulai')->whereNull('jam_selesai')->count(),
            ];
        }

        $query = PresensiKaryawan::with(['user', 'lokasiPresensi'])
            ->whereHas('user', function ($q) use ($roleFilter) {
                if ($roleFilter) {
                    $q->where('role', $roleFilter);
                } else {
                    $q->whereIn('role', ['admin', 'kepala_sekolah', 'karyawan']);
                }
            })
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($userId) {
            $query->where('user_id', $userId);
        }
        if ($lokasiId) {
            $query->where('lokasi_presensi_id', $lokasiId);
        }

        $allRecords = (clone $query)->orderByDesc('tgl_presensi')->orderByDesc('jam_mulai')->get();

        $totalPresensi = $allRecords->count();
        $totalHadirLengkap = $allRecords->whereNotNull('jam_selesai')->count();
        $totalSedangProses = $allRecords->whereNotNull('jam_mulai')->whereNull('jam_selesai')->count();

        return [
            'records' => $allRecords,
            'totalPresensi' => $totalPresensi,
            'totalHadir' => $totalHadirLengkap,
            'totalProses' => $totalSedangProses,
        ];
    }

    /**
     * Dapatkan data presensi Mahasiswa Magang / Siswa PKL.
     */
    public function getLaporanMagangData(array $filters, bool $summaryOnly = false): array
    {
        $startDate = Carbon::parse($filters['start_date'] ?? Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString())->startOfDay();
        $endDate = Carbon::parse($filters['end_date'] ?? Carbon::now('Asia/Jakarta')->endOfDay()->toDateString())->endOfDay();

        $userId = $filters['user_id'] ?? null;
        $lokasiId = $filters['lokasi_presensi_id'] ?? null;

        if ($summaryOnly) {
            $countQuery = PresensiKaryawan::whereHas('user', fn ($q) => $q->where('role', 'magang'))
                ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($userId) {
                $countQuery->where('user_id', $userId);
            }
            if ($lokasiId) {
                $countQuery->where('lokasi_presensi_id', $lokasiId);
            }

            // Ringkasan tetap menghitung seluruh metrik untuk card global
            $rows = (clone $countQuery)->get(['jam_mulai', 'jam_selesai']);
            $totalMenitKerja = 0;
            foreach ($rows as $r) {
                if ($r->jam_mulai && $r->jam_selesai) {
                    try {
                        $m = Carbon::parse($r->jam_mulai);
                        $s = Carbon::parse($r->jam_selesai);
                        if ($s->gt($m)) {
                            $totalMenitKerja += $m->diffInMinutes($s);
                        }
                    } catch (\Throwable) {
                    }
                }
            }

            return [
                'records' => collect(),
                'totalPresensi' => $rows->count(),
                'totalHadir' => $rows->whereNotNull('jam_selesai')->count(),
                'totalProses' => $rows->whereNotNull('jam_mulai')->whereNull('jam_selesai')->count(),
                'totalJamKerja' => round($totalMenitKerja / 60, 1),
            ];
        }

        $query = PresensiKaryawan::with(['user.magang', 'lokasiPresensi'])
            ->whereHas('user', fn ($q) => $q->where('role', 'magang'))
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($userId) {
            $query->where('user_id', $userId);
        }
        if ($lokasiId) {
            $query->where('lokasi_presensi_id', $lokasiId);
        }

        $allRecords = (clone $query)->orderByDesc('tgl_presensi')->orderByDesc('jam_mulai')->get();

        $totalPresensi = $allRecords->count();
        $totalHadirLengkap = $allRecords->whereNotNull('jam_selesai')->count();
        $totalSedangProses = $allRecords->whereNotNull('jam_mulai')->whereNull('jam_selesai')->count();

        $totalMenitKerja = 0;
        foreach ($allRecords as $r) {
            if ($r->jam_mulai && $r->jam_selesai) {
                try {
                    $m = Carbon::parse($r->jam_mulai);
                    $s = Carbon::parse($r->jam_selesai);
                    if ($s->gt($m)) {
                        $totalMenitKerja += $m->diffInMinutes($s);
                    }
                } catch (\Throwable) {
                }
            }
        }

        return [
            'records' => $allRecords,
            'totalPresensi' => $totalPresensi,
            'totalHadir' => $totalHadirLengkap,
            'totalProses' => $totalSedangProses,
            'totalJamKerja' => round($totalMenitKerja / 60, 1),
        ];
    }

    /**
     * Dapatkan data rekapitulasi perizinan (Tutor, Magang, & Izin Manual Admin) dan pengajuan lupa lapor.
     */
    public function getLaporanPerizinanData(array $filters, bool $summaryOnly = false): array
    {
        $startDate = Carbon::parse($filters['start_date'] ?? Carbon::now('Asia/Jakarta')->subDays(30)->toDateString(), 'Asia/Jakarta')->startOfDay();
        $endDate = Carbon::parse($filters['end_date'] ?? Carbon::now('Asia/Jakarta')->endOfMonth()->toDateString(), 'Asia/Jakarta')->endOfDay();
        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();

        $tutorId = $filters['tutor_id'] ?? null;
        $role = $filters['role'] ?? null;
        $status = $filters['status'] ?? null;

        $statusValues = match ($status) {
            'pending', 'menunggu' => ['pending', 'menunggu'],
            'disetujui', 'approved' => ['disetujui', 'approved'],
            'ditolak', 'rejected' => ['ditolak', 'rejected'],
            default => $status ? [$status] : null,
        };

        // 1. Pengajuan Izin & Sakit (Tutor, Magang, dan role lainnya)
        $izinQuery = PengajuanIzinSakit::where(function ($q) use ($startDateStr, $endDateStr, $startDate, $endDate) {
            $q->where(function ($overlap) use ($startDateStr, $endDateStr) {
                $overlap->whereDate('tgl_mulai', '<=', $endDateStr)
                    ->whereDate('tgl_selesai', '>=', $startDateStr);
            })->orWhereBetween('created_at', [$startDate, $endDate]);
        });

        if ($role === 'magang') {
            $izinQuery->where(function ($q) {
                $q->where('role', 'magang')->orWhereNull('tutor_id');
            });
        } elseif ($role === 'tutor') {
            $izinQuery->where(function ($q) {
                $q->where('role', 'tutor')->orWhere(function ($sub) {
                    $sub->whereNull('role')->whereNotNull('tutor_id');
                });
            });
        } elseif ($role) {
            $izinQuery->where('role', $role);
        }

        if ($tutorId) {
            $izinQuery->where('tutor_id', $tutorId);
        }
        if ($statusValues) {
            $izinQuery->whereIn('status', $statusValues);
        }

        // 2. Pengajuan Lupa Lapor (Tutor, Magang, dan role lainnya)
        $lupaQuery = PengajuanLupaLapor::where(function ($q) use ($startDateStr, $endDateStr, $startDate, $endDate) {
            $q->whereBetween('tanggal', [$startDateStr, $endDateStr])
                ->orWhereBetween('created_at', [$startDate, $endDate]);
        });

        if ($role === 'magang') {
            $lupaQuery->where(function ($q) {
                $q->where('role', 'magang')->orWhereNull('tutor_id');
            });
        } elseif ($role === 'tutor') {
            $lupaQuery->where(function ($q) {
                $q->where('role', 'tutor')->orWhere(function ($sub) {
                    $sub->whereNull('role')->whereNotNull('tutor_id');
                });
            });
        } elseif ($role) {
            $lupaQuery->where('role', $role);
        }

        if ($tutorId) {
            $lupaQuery->where('tutor_id', $tutorId);
        }
        if ($statusValues) {
            $lupaQuery->whereIn('status', $statusValues);
        }

        // 3. Input Izin Manual Admin dari /admin/izin (disimpan langsung di tabel presensi tanpa pengajuan_izin_sakit_id)
        $includeManualIzin = (! $role || $role === 'tutor')
            && (! $statusValues || in_array('disetujui', $statusValues, true));

        $manualIzinQuery = Presensi::whereIn('status', ['izin', 'sakit'])
            ->whereNull('pengajuan_izin_sakit_id')
            ->whereBetween('tgl_presensi', [$startDateStr, $endDateStr]);

        if ($tutorId) {
            $manualIzinQuery->where('tutor_id', $tutorId);
        }

        if ($summaryOnly) {
            $manualCount = $includeManualIzin
                ? (clone $manualIzinQuery)
                    ->selectRaw('COUNT(DISTINCT CONCAT(tutor_id, "_", DATE(tgl_presensi), "_", status)) as agg')
                    ->value('agg')
                : 0;
            $manualCount = (int) $manualCount;

            return [
                'izinRecords' => collect(),
                'lupaRecords' => collect(),
                'manualIzinRecords' => collect(),
                'totalIzinSakit' => (clone $izinQuery)->count(),
                'totalLupaLapor' => (clone $lupaQuery)->count(),
                'totalManualIzin' => $manualCount,
                'totalPending' => (clone $izinQuery)->whereIn('status', ['pending', 'menunggu'])->count()
                    + (clone $lupaQuery)->whereIn('status', ['pending', 'menunggu'])->count(),
                'totalDisetujui' => (clone $izinQuery)->whereIn('status', ['disetujui', 'approved'])->count()
                    + (clone $lupaQuery)->whereIn('status', ['disetujui', 'approved'])->count()
                    + $manualCount,
                'totalDitolak' => (clone $izinQuery)->whereIn('status', ['ditolak', 'rejected'])->count()
                    + (clone $lupaQuery)->whereIn('status', ['ditolak', 'rejected'])->count(),
            ];
        }

        $izinRecords = (clone $izinQuery)
            ->with(['tutor.user', 'user.magang', 'verifikator'])
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id')
            ->get();

        $lupaRecords = (clone $lupaQuery)
            ->with(['tutor.user', 'murid', 'siswa', 'user.magang'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $manualIzinRecords = collect();
        if ($includeManualIzin) {
            $manualIzinRecords = (clone $manualIzinQuery)
                ->with(['tutor.user', 'murid', 'siswa'])
                ->orderByDesc('tgl_presensi')
                ->orderByDesc('id')
                ->get()
                ->groupBy(function (Presensi $p) {
                    $tgl = $p->tgl_presensi instanceof Carbon ? $p->tgl_presensi->toDateString() : substr((string) $p->tgl_presensi, 0, 10);

                    return $p->tutor_id.'_'.$tgl.'_'.$p->status;
                })
                ->map(function ($group) {
                    /** @var Presensi $first */
                    $first = $group->first();
                    $muridNames = $group->map(fn (Presensi $p) => $p->murid?->nama_murid ?? $p->siswa?->nama_murid)->filter()->unique()->values();

                    return (object) [
                        'id' => $first->id,
                        'tutor_nama' => $first->tutor?->nama_lengkap ?? '-',
                        'tgl_presensi' => $first->tgl_presensi instanceof Carbon ? $first->tgl_presensi->toDateString() : substr((string) $first->tgl_presensi, 0, 10),
                        'status' => $first->status,
                        'jumlah_murid' => $muridNames->count(),
                        'daftar_murid' => $muridNames->implode(', '),
                        'keterangan' => $first->materi ?: 'Input izin manual oleh Administrator',
                    ];
                })
                ->values();
        }

        $totalIzinSakit = $izinRecords->count();
        $totalLupaLapor = $lupaRecords->count();
        $totalManualIzin = $manualIzinRecords->count();

        $totalPending = $izinRecords->whereIn('status', ['pending', 'menunggu'])->count()
            + $lupaRecords->whereIn('status', ['pending', 'menunggu'])->count();
        $totalDisetujui = $izinRecords->whereIn('status', ['disetujui', 'approved'])->count()
            + $lupaRecords->whereIn('status', ['disetujui', 'approved'])->count()
            + $totalManualIzin;
        $totalDitolak = $izinRecords->whereIn('status', ['ditolak', 'rejected'])->count()
            + $lupaRecords->whereIn('status', ['ditolak', 'rejected'])->count();

        return [
            'izinRecords' => $izinRecords,
            'lupaRecords' => $lupaRecords,
            'manualIzinRecords' => $manualIzinRecords,
            'totalIzinSakit' => $totalIzinSakit,
            'totalLupaLapor' => $totalLupaLapor,
            'totalManualIzin' => $totalManualIzin,
            'totalPending' => $totalPending,
            'totalDisetujui' => $totalDisetujui,
            'totalDitolak' => $totalDitolak,
        ];
    }

    /**
     * Dapatkan data matriks presensi bulanan (Buku Induk Ledger Tanggal 1-31).
     */
    public function getMatriksBulananMurid(int $bulan, int $tahun, ?int $kelasId = null, ?int $jenjangId = null, bool $summaryOnly = false): array
    {
        $start = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();
        $daysInMonth = $start->daysInMonth;

        $muridQuery = Murid::where('status_murid', 'aktif');

        if ($kelasId) {
            $muridQuery->where('kelas_id', $kelasId);
        }
        if ($jenjangId) {
            $muridQuery->whereHas('relKelas', fn ($q) => $q->where('jenjang_paket_id', $jenjangId));
        }

        if ($summaryOnly) {
            $totalCount = $muridQuery->count();

            return [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'daysInMonth' => $daysInMonth,
                'matrix' => [],
                'totalMurid' => $totalCount,
                'totalSiswa' => $totalCount,
            ];
        }

        $murids = (clone $muridQuery)->with(['relKelas.masterJenjang'])->orderBy('nama_murid')->get();

        // Ambil data presensi mandiri dalam bulan ini dan indeks O(1)
        $presensis = PresensiMandiriMurid::whereBetween('tgl_presensi', [$start->toDateString(), $end->toDateString()])
            ->get();
        $presensiMap = [];
        foreach ($presensis as $p) {
            $mId = (int) ($p->murid_id ?: $p->siswa_id);
            $dStr = $p->tgl_presensi instanceof \DateTimeInterface ? $p->tgl_presensi->format('Y-m-d') : substr((string) $p->tgl_presensi, 0, 10);
            $presensiMap[$mId.'_'.$dStr] = $p;
        }

        // Ambil juga data presensi tutor (kegiatan KBM: hadir, izin, sakit, alpha) sebagai fallback jika presensi mandiri belum ada
        $presensiTutor = Presensi::whereBetween('tgl_presensi', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status', ['hadir', 'izin', 'sakit', 'alpha'])
            ->get();
        $presensiTutorMap = [];
        foreach ($presensiTutor as $pt) {
            $mId = (int) ($pt->murid_id ?: $pt->siswa_id);
            $dStr = $pt->tgl_presensi instanceof \DateTimeInterface ? $pt->tgl_presensi->format('Y-m-d') : substr((string) $pt->tgl_presensi, 0, 10);
            $key = $mId.'_'.$dStr;
            if (! isset($presensiTutorMap[$key]) || $pt->status === 'hadir') {
                $presensiTutorMap[$key] = $pt;
            }
        }

        // Ambil jadwal sesi KBM aktif (tidak dibatalkan) dalam bulan ini untuk evaluasi sesi alpha/terlewat
        $jadwalSesis = JadwalSesi::whereBetween('tanggal_rencana', [$start->toDateString(), $end->toDateString()])
            ->where('status', '!=', 'dibatalkan')
            ->get();
        $jadwalSesiMap = [];
        foreach ($jadwalSesis as $js) {
            $mId = (int) ($js->murid_id ?: $js->siswa_id);
            $dStr = $js->tanggal_rencana instanceof \DateTimeInterface ? $js->tanggal_rencana->format('Y-m-d') : substr((string) $js->tanggal_rencana, 0, 10);
            $jadwalSesiMap[$mId.'_'.$dStr][] = $js;
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        $todayStr = $nowWib->toDateString();
        $toleranceMinutes = (int) (PengaturanPresensi::getSettings()['tolerance_minutes'] ?? 30);

        $matrix = [];

        foreach ($murids as $murid) {
            $rowDays = [];
            $hadirCount = 0;
            $izinCount = 0;
            $sakitCount = 0;
            $alphaCount = 0;

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateStr = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                $dayCarbon = Carbon::parse($dateStr);
                $isSunday = ($dayCarbon->dayOfWeek === Carbon::SUNDAY);

                // Cek presensi mandiri O(1)
                $pRecord = $presensiMap[$murid->id.'_'.$dateStr] ?? null;

                $status = '-';
                if ($pRecord) {
                    if ($pRecord->status === 'hadir') {
                        $status = 'H';
                        $hadirCount++;
                    } elseif ($pRecord->status === 'izin') {
                        $status = 'I';
                        $izinCount++;
                    } elseif ($pRecord->status === 'sakit') {
                        $status = 'S';
                        $sakitCount++;
                    } elseif ($pRecord->status === 'alpha') {
                        $status = 'A';
                        $alphaCount++;
                    }
                } else {
                    // Cek presensi KBM dari tutor O(1)
                    $pTutorRecord = $presensiTutorMap[$murid->id.'_'.$dateStr] ?? null;
                    if ($pTutorRecord) {
                        if ($pTutorRecord->status === 'hadir') {
                            $status = 'H';
                            $hadirCount++;
                        } elseif ($pTutorRecord->status === 'izin') {
                            $status = 'I';
                            $izinCount++;
                        } elseif ($pTutorRecord->status === 'sakit') {
                            $status = 'S';
                            $sakitCount++;
                        } elseif ($pTutorRecord->status === 'alpha') {
                            $status = 'A';
                            $alphaCount++;
                        }
                    } else {
                        // Cek jadwal sesi KBM aktif (tidak dibatalkan) pada tanggal ini
                        $daySesis = $jadwalSesiMap[$murid->id.'_'.$dateStr] ?? [];
                        if (! empty($daySesis)) {
                            $resolvedSesiStatus = null;
                            foreach ($daySesis as $sesi) {
                                $sKehadiran = $sesi->status_kehadiran_murid ?? $sesi->status_kehadiran_siswa;
                                if ($sKehadiran === 'hadir' || $sesi->status === 'selesai') {
                                    $resolvedSesiStatus = 'H';
                                    break;
                                }
                                if ($sKehadiran === 'izin') {
                                    $resolvedSesiStatus = 'I';
                                } elseif ($sKehadiran === 'sakit' && $resolvedSesiStatus !== 'I') {
                                    $resolvedSesiStatus = 'S';
                                } elseif ($sKehadiran === 'alpha' && ! in_array($resolvedSesiStatus, ['I', 'S'], true)) {
                                    $resolvedSesiStatus = 'A';
                                } elseif ($sesi->status === 'terjadwal' && $resolvedSesiStatus === null) {
                                    $isPastSesi = false;
                                    if ($dateStr < $todayStr) {
                                        $isPastSesi = true;
                                    } elseif ($dateStr === $todayStr) {
                                        $jamPulangStr = substr((string) ($sesi->jam_pulang_rencana ?: '23:59'), 0, 5);
                                        $deadline = Carbon::createFromFormat('Y-m-d H:i', $dateStr.' '.$jamPulangStr, 'Asia/Jakarta')
                                            ->addMinutes($toleranceMinutes);
                                        $isPastSesi = $nowWib->gt($deadline);
                                    }

                                    if ($isPastSesi) {
                                        $resolvedSesiStatus = 'A';
                                    }
                                }
                            }

                            if ($resolvedSesiStatus === 'H') {
                                $status = 'H';
                                $hadirCount++;
                            } elseif ($resolvedSesiStatus === 'I') {
                                $status = 'I';
                                $izinCount++;
                            } elseif ($resolvedSesiStatus === 'S') {
                                $status = 'S';
                                $sakitCount++;
                            } elseif ($resolvedSesiStatus === 'A') {
                                $status = 'A';
                                $alphaCount++;
                            } elseif ($isSunday) {
                                $status = 'L';
                            }
                        } elseif ($isSunday) {
                            $status = 'L'; // Libur Minggu
                        }
                    }
                }

                $rowDays[$d] = [
                    'date' => $dateStr,
                    'dayName' => $dayCarbon->isoFormat('dd'),
                    'isSunday' => $isSunday,
                    'status' => $status,
                ];
            }

            $totalSesi = $hadirCount + $izinCount + $sakitCount + $alphaCount;
            $keaktifan = $totalSesi > 0 ? round(($hadirCount / $totalSesi) * 100) : 0;

            $matrix[] = [
                'murid' => $murid,
                'siswa' => $murid, // compatibility
                'days' => $rowDays,
                'hadir' => $hadirCount,
                'izin' => $izinCount,
                'sakit' => $sakitCount,
                'alpha' => $alphaCount,
                'totalSesi' => $totalSesi,
                'keaktifan' => $keaktifan,
            ];
        }

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'daysInMonth' => $daysInMonth,
            'matrix' => $matrix,
            'totalMurid' => $murids->count(),
            'totalSiswa' => $murids->count(),
        ];
    }

    /** Alias untuk backward compatibility */
    public function getMatriksBulananSiswa(int $bulan, int $tahun, ?int $kelasId = null, ?int $jenjangId = null, bool $summaryOnly = false): array
    {
        return $this->getMatriksBulananMurid($bulan, $tahun, $kelasId, $jenjangId, $summaryOnly);
    }

    /**
     * Dapatkan visual analytics data untuk chart.js.
     */
    public function getVisualChartData(Carbon $startDate, Carbon $endDate): array
    {
        // 1. Tren Harian Presensi Seluruh Entitas (Tutor KBM, Murid Mandiri, Pegawai & Magang)
        $dailyStats = Presensi::selectRaw('DATE(tgl_presensi) as date,
                SUM(CASE WHEN status = \'hadir\' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN status IN (\'izin\', \'sakit\') THEN 1 ELSE 0 END) as izin')
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $tutorHadirMap = $dailyStats->pluck('hadir', 'date');
        $tutorIzinMap = $dailyStats->pluck('izin', 'date');

        $muridDaily = PresensiMandiriMurid::selectRaw('DATE(tgl_presensi) as date,
                SUM(CASE WHEN status = \'hadir\' THEN 1 ELSE 0 END) as hadir')
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->groupBy('date')
            ->pluck('hadir', 'date');

        $karyawanDaily = PresensiKaryawan::selectRaw('DATE(tgl_presensi) as date,
                SUM(CASE WHEN status = \'hadir\' OR (jam_mulai IS NOT NULL AND status NOT IN (\'izin\', \'sakit\', \'alpha\')) THEN 1 ELSE 0 END) as hadir')
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->groupBy('date')
            ->pluck('hadir', 'date');

        // Pegawai & Magang dipecah per hari (relasi users.role dan profil magang)
        $magangDaily = PresensiKaryawan::selectRaw('DATE(presensi_karyawan.tgl_presensi) as date,
                SUM(CASE WHEN presensi_karyawan.status = \'hadir\' OR (presensi_karyawan.jam_mulai IS NOT NULL AND presensi_karyawan.status NOT IN (\'izin\', \'sakit\', \'alpha\')) THEN 1 ELSE 0 END) as hadir')
            ->join('users', 'users.id', '=', 'presensi_karyawan.user_id')
            ->where(function ($q) {
                $q->whereRaw('LOWER(users.role) = ?', ['magang'])
                    ->orWhereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('magang')
                            ->whereColumn('magang.user_id', 'users.id');
                    });
            })
            ->whereBetween('presensi_karyawan.tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->groupBy('date')
            ->pluck('hadir', 'date');

        $pegawaiOnlyDaily = PresensiKaryawan::selectRaw('DATE(presensi_karyawan.tgl_presensi) as date,
                SUM(CASE WHEN presensi_karyawan.status = \'hadir\' OR (presensi_karyawan.jam_mulai IS NOT NULL AND presensi_karyawan.status NOT IN (\'izin\', \'sakit\', \'alpha\')) THEN 1 ELSE 0 END) as hadir')
            ->join('users', 'users.id', '=', 'presensi_karyawan.user_id')
            ->where(function ($q) {
                $q->whereRaw('LOWER(users.role) != ?', ['magang'])
                    ->whereNotExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('magang')
                            ->whereColumn('magang.user_id', 'users.id');
                    });
            })
            ->whereBetween('presensi_karyawan.tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->groupBy('date')
            ->pluck('hadir', 'date');

        $allDates = $dailyStats->pluck('date')
            ->merge($muridDaily->keys())
            ->merge($karyawanDaily->keys())
            ->merge($magangDaily->keys())
            ->merge($pegawaiOnlyDaily->keys())
            ->unique()
            ->sort()
            ->values();

        $labels = $allDates->map(fn ($d) => Carbon::parse($d)->format('d M'))->toArray();
        $dataHadir = $allDates->map(fn ($d) => (int) ($tutorHadirMap[$d] ?? 0))->toArray();
        $dataIzin = $allDates->map(fn ($d) => (int) ($tutorIzinMap[$d] ?? 0))->toArray();
        $dataMurid = $allDates->map(fn ($d) => (int) ($muridDaily[$d] ?? 0))->toArray();
        $dataPegawai = $allDates->map(fn ($d) => (int) ($pegawaiOnlyDaily[$d] ?? 0))->toArray();
        $dataMagang = $allDates->map(fn ($d) => (int) ($magangDaily[$d] ?? 0))->toArray();

        // 2. Komposisi Moda Pembelajaran
        $modaStats = Presensi::selectRaw('moda_pembelajaran, COUNT(*) as count')
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->groupBy('moda_pembelajaran')
            ->pluck('count', 'moda_pembelajaran')
            ->toArray();

        $modaLabels = ['Tatap Muka di Sekolah', 'Kunjungan Rumah (Home Visit)', 'Distance Learning / Online'];
        $modaData = [
            $modaStats['sekolah'] ?? 0,
            $modaStats['kunjungan_rumah'] ?? 0,
            $modaStats['online'] ?? 0,
        ];

        // 3. Distribusi Kehadiran per Jenjang Paket Murid
        $jenjangs = JenjangPaket::aktif()->orderBy('urutan')->get();
        $jenjangLabels = [];
        $jenjangData = [];

        foreach ($jenjangs as $j) {
            $count = PresensiMandiriMurid::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
                ->where('status', 'hadir')
                ->whereHas('murid.relKelas', fn ($q) => $q->where('jenjang_paket_id', $j->id))
                ->count();

            $jenjangLabels[] = $j->nama_jenjang;
            $jenjangData[] = $count;
        }

        return [
            'chartLabels' => $labels,
            'chartDataHadir' => $dataHadir,
            'chartDataIzin' => $dataIzin,
            'chartDataMurid' => $dataMurid,
            'chartDataPegawai' => $dataPegawai,
            'chartDataMagang' => $dataMagang,
            'modaLabels' => $modaLabels,
            'modaData' => $modaData,
            'jenjangLabels' => $jenjangLabels,
            'jenjangData' => $jenjangData,
        ];
    }

    /**
     * Dapatkan komposisi status kehadiran gabungan 4 entitas (Tutor KBM, Murid Mandiri, Pegawai & Magang).
     */
    public function getStatusComposition(Carbon $startDate, Carbon $endDate): array
    {
        $tutor = Presensi::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('SUM(CASE WHEN status = \'hadir\' AND jam_selesai IS NOT NULL THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN jam_mulai IS NOT NULL AND jam_selesai IS NULL THEN 1 ELSE 0 END) as proses,
                SUM(CASE WHEN status = \'izin\' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN status = \'sakit\' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN status = \'alpha\' THEN 1 ELSE 0 END) as alpha')
            ->first();

        $murid = PresensiMandiriMurid::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('SUM(CASE WHEN status = \'hadir\' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN status = \'izin\' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN status = \'sakit\' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN status = \'alpha\' THEN 1 ELSE 0 END) as alpha')
            ->first();

        $karyawan = PresensiKaryawan::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('SUM(CASE WHEN (status = \'hadir\' OR jam_mulai IS NOT NULL) AND jam_selesai IS NOT NULL AND status NOT IN (\'izin\', \'sakit\', \'alpha\') THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN jam_mulai IS NOT NULL AND jam_selesai IS NULL AND status NOT IN (\'izin\', \'sakit\', \'alpha\') THEN 1 ELSE 0 END) as proses,
                SUM(CASE WHEN status = \'izin\' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN status = \'sakit\' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN status = \'alpha\' THEN 1 ELSE 0 END) as alpha')
            ->first();

        return [
            'hadir' => (int) ($tutor->hadir ?? 0) + (int) ($murid->hadir ?? 0) + (int) ($karyawan->hadir ?? 0),
            'proses' => (int) ($tutor->proses ?? 0) + (int) ($karyawan->proses ?? 0),
            'izin' => (int) ($tutor->izin ?? 0) + (int) ($murid->izin ?? 0) + (int) ($karyawan->izin ?? 0),
            'sakit' => (int) ($tutor->sakit ?? 0) + (int) ($murid->sakit ?? 0) + (int) ($karyawan->sakit ?? 0),
            'alpha' => (int) ($tutor->alpha ?? 0) + (int) ($murid->alpha ?? 0) + (int) ($karyawan->alpha ?? 0),
        ];
    }

    /**
     * Dapatkan data gabungan presensi pada hari operasional berjalan lintas seluruh peran
     * (Tutor KBM, Murid Mandiri, Pegawai/Pimpinan, dan Mahasiswa Magang).
     */
    public function getLaporanHariOperasionalData(array $filters = [], bool $summaryOnly = false): array
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $tanggalStr = ! empty($filters['tanggal_operasional'])
            ? Carbon::parse($filters['tanggal_operasional'])->toDateString()
            : $nowWib->toDateString();

        $tanggalCarbon = Carbon::parse($tanggalStr, 'Asia/Jakarta');
        $hariNama = ucfirst($tanggalCarbon->locale('id')->isoFormat('dddd'));
        $tanggalLabel = $tanggalCarbon->locale('id')->translatedFormat('l, d F Y');

        $roleFilter = ! empty($filters['role_harian']) ? strtolower((string) $filters['role_harian']) : null;
        $statusFilter = ! empty($filters['status_harian']) ? strtolower((string) $filters['status_harian']) : null;
        $lokasiId = ! empty($filters['lokasi_presensi_id']) ? (int) $filters['lokasi_presensi_id'] : null;

        // 1. Ambil Presensi Tutor (dikelompokkan per kode_pertemuan / sesi agar sesi multi-murid terhitung 1 aktivitas tutor)
        $tutorQuery = Presensi::with(['tutor.user', 'murid.relKelas', 'siswa.relKelas', 'lokasiPresensi'])
            ->whereDate('tgl_presensi', $tanggalStr);
        if ($lokasiId) {
            $tutorQuery->where('lokasi_presensi_id', $lokasiId);
        }
        $tutorRaw = $tutorQuery->orderByDesc('jam_mulai')->orderByDesc('id')->get();

        $tutorGroups = $tutorRaw->groupBy(function (Presensi $p) {
            if (! empty($p->kode_pertemuan)) {
                return 'PRT:'.$p->kode_pertemuan;
            }
            if ($p->foto_mulai) {
                return 'FOTO:'.$p->tutor_id.'_'.$p->foto_mulai;
            }

            return 'ROW:'.$p->id;
        });

        // 2. Ambil Presensi Mandiri Murid
        $muridQuery = PresensiMandiriMurid::with(['murid.relKelas.masterJenjang', 'lokasiPresensi'])
            ->whereDate('tgl_presensi', $tanggalStr);
        if ($lokasiId) {
            $muridQuery->where('lokasi_presensi_id', $lokasiId);
        }
        $muridRaw = $muridQuery->orderByDesc('jam_masuk')->orderByDesc('id')->get();

        // 3. Ambil Presensi Pegawai & Magang
        $karyawanQuery = PresensiKaryawan::with(['user.magang', 'lokasiPresensi'])
            ->whereDate('tgl_presensi', $tanggalStr);
        if ($lokasiId) {
            $karyawanQuery->where('lokasi_presensi_id', $lokasiId);
        }
        $karyawanRaw = $karyawanQuery->orderByDesc('jam_mulai')->orderByDesc('id')->get();

        $pegawaiRaw = $karyawanRaw->filter(fn (PresensiKaryawan $k) => ($k->user?->role ?? 'karyawan') !== 'magang');
        $magangRaw = $karyawanRaw->filter(fn (PresensiKaryawan $k) => ($k->user?->role ?? '') === 'magang');

        $totalTutor = $tutorGroups->count();
        $totalMurid = $muridRaw->count();
        $totalPegawai = $pegawaiRaw->count();
        $totalMagang = $magangRaw->count();
        $totalSemua = $totalTutor + $totalMurid + $totalPegawai + $totalMagang;

        if ($summaryOnly) {
            return [
                'tanggal' => $tanggalStr,
                'hariNama' => $hariNama,
                'tanggalLabel' => $tanggalLabel,
                'isToday' => ($tanggalStr === $nowWib->toDateString()),
                'totalSemua' => $totalSemua,
                'totalTutor' => $totalTutor,
                'totalMurid' => $totalMurid,
                'totalPegawai' => $totalPegawai,
                'totalMagang' => $totalMagang,
                'totalSelesai' => 0,
                'totalProses' => 0,
                'records' => collect(),
            ];
        }

        $unified = collect();

        // Transform Tutor Groups
        foreach ($tutorGroups as $items) {
            /** @var Presensi $first */
            $first = $items->first();
            $tutorName = $first->tutor?->nama_lengkap ?? 'Tutor PKBM';
            $muridNames = $items->map(function (Presensi $item) {
                $m = $item->murid ?? $item->siswa;

                return $m?->nama_murid ?? ($m?->nama_siswa ?? 'Murid');
            })->unique()->values();

            $muridDisplay = $muridNames->count() > 1
                ? $muridNames->implode(', ').' ('.$muridNames->count().' Murid)'
                : ($muridNames->first() ?? '-');

            $stRaw = strtolower((string) $first->status);
            if ($stRaw === 'hadir' && $first->jam_selesai) {
                $statusKey = 'selesai';
                $statusLabel = 'Hadir Selesai';
                $statusBadgeClass = 'bg-success-light text-success';
            } elseif ($first->jam_mulai && ! $first->jam_selesai && $stRaw === 'hadir') {
                $statusKey = 'proses';
                $statusLabel = 'Sedang Mengajar';
                $statusBadgeClass = 'bg-info-light text-info';
            } elseif (in_array($stRaw, ['izin', 'sakit'], true)) {
                $statusKey = 'izin';
                $statusLabel = ucfirst($stRaw);
                $statusBadgeClass = 'bg-warning-light text-warning';
            } else {
                $statusKey = 'alpha';
                $statusLabel = ucfirst($stRaw ?: 'Hadir');
                $statusBadgeClass = 'bg-danger-light text-danger';
            }

            $jamMasuk = $first->jam_mulai ? substr((string) $first->jam_mulai, 0, 5) : '-';
            $jamPulang = $first->jam_selesai ? substr((string) $first->jam_selesai, 0, 5) : '-';

            $unified->push((object) [
                'id' => 'tutor_'.$first->id,
                'nama' => $tutorName,
                'role_key' => 'tutor',
                'role_label' => 'Tutor KBM',
                'role_badge_class' => 'bg-primary-light text-primary',
                'sub_info' => 'Mengajar: '.$muridDisplay,
                'moda_info' => $first->moda_label ?? 'Tatap Muka',
                'jam_masuk' => $jamMasuk,
                'jam_pulang' => $jamPulang,
                'sort_time' => $first->jam_mulai ? (string) $first->jam_mulai : '00:00:00',
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_badge_class' => $statusBadgeClass,
                'foto_masuk_url' => $first->foto_mulai ? $first->foto_mulai_url : null,
                'foto_pulang_url' => $first->foto_selesai ? $first->foto_selesai_url : null,
                'lokasi_masuk' => ($first->lokasi_mulai && $first->lokasi_mulai !== '-') ? $first->lokasi_mulai : null,
                'lokasi_pulang' => ($first->lokasi_selesai && $first->lokasi_selesai !== '-') ? $first->lokasi_selesai : null,
                'titik_nama' => $first->lokasiPresensi?->nama_lokasi ?? 'Pusat PKBM',
                'titik_lat' => $first->lokasiPresensi?->latitude ?? '',
                'titik_lng' => $first->lokasiPresensi?->longitude ?? '',
                'titik_radius' => $first->lokasiPresensi?->radius_meter ?? '',
            ]);
        }

        // Transform Murid Mandiri
        foreach ($muridRaw as $pm) {
            $mObj = $pm->murid ?? $pm->siswa;
            $muridName = $mObj?->nama_murid ?? ($mObj?->nama_siswa ?? 'Murid');
            $kelasName = $mObj?->relKelas?->nama_kelas ?? 'Reguler';
            $jenjangLabel = $mObj?->jenjang_paket_label ?? '';

            $stRaw = strtolower((string) $pm->status);
            $isTerlambat = method_exists($pm, 'isTerlambat') && $pm->isTerlambat();
            if ($stRaw === 'hadir') {
                $statusKey = 'selesai';
                $statusLabel = $isTerlambat ? 'Hadir (+'.$pm->menit_keterlambatan.'m)' : 'Hadir Tepat Waktu';
                $statusBadgeClass = $isTerlambat ? 'bg-warning-light text-warning' : 'bg-success-light text-success';
            } elseif (in_array($stRaw, ['izin', 'sakit'], true)) {
                $statusKey = 'izin';
                $statusLabel = ucfirst($stRaw);
                $statusBadgeClass = 'bg-warning-light text-warning';
            } else {
                $statusKey = 'alpha';
                $statusLabel = ucfirst($stRaw ?: 'Hadir');
                $statusBadgeClass = 'bg-danger-light text-danger';
            }

            $jamMasuk = $pm->jam_masuk ? substr((string) $pm->jam_masuk, 0, 5) : '-';
            $jamPulang = $pm->jam_pulang ? substr((string) $pm->jam_pulang, 0, 5) : '-';

            $unified->push((object) [
                'id' => 'murid_'.$pm->id,
                'nama' => $muridName,
                'role_key' => 'murid',
                'role_label' => 'Murid',
                'role_badge_class' => 'bg-info-light text-info',
                'sub_info' => $kelasName.($jenjangLabel ? ' • '.$jenjangLabel : ''),
                'moda_info' => 'Presensi Mandiri',
                'jam_masuk' => $jamMasuk,
                'jam_pulang' => $jamPulang,
                'sort_time' => $pm->jam_masuk ? (string) $pm->jam_masuk : '00:00:00',
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_badge_class' => $statusBadgeClass,
                'foto_masuk_url' => $pm->foto_masuk ? $pm->foto_masuk_url : null,
                'foto_pulang_url' => $pm->foto_pulang ? $pm->foto_pulang_url : null,
                'lokasi_masuk' => ($pm->lokasi_masuk && $pm->lokasi_masuk !== '-') ? $pm->lokasi_masuk : null,
                'lokasi_pulang' => ($pm->lokasi_pulang && $pm->lokasi_pulang !== '-') ? $pm->lokasi_pulang : null,
                'titik_nama' => $pm->lokasiPresensi?->nama_lokasi ?? 'Sekolah PKBM',
                'titik_lat' => $pm->lokasiPresensi?->latitude ?? '',
                'titik_lng' => $pm->lokasiPresensi?->longitude ?? '',
                'titik_radius' => $pm->lokasiPresensi?->radius_meter ?? '',
            ]);
        }

        // Transform Pegawai & Magang
        foreach ($karyawanRaw as $pk) {
            $userRole = strtolower((string) ($pk->user?->role ?? 'karyawan'));
            $isMagang = ($userRole === 'magang');

            $roleKey = $isMagang ? 'magang' : 'pegawai';
            $roleLabel = match ($userRole) {
                'admin' => 'Admin',
                'kepala_sekolah' => 'Kepala Sekolah',
                'magang' => 'Magang (PKL)',
                default => 'Pegawai / Staf',
            };
            $roleBadgeClass = $isMagang ? 'bg-warning-light text-warning' : 'bg-success-light text-success';

            $subInfo = $isMagang
                ? ($pk->user?->magang?->asal_instansi ?? 'Mahasiswa Magang / PKL')
                : ($pk->shift_nama ?: 'Manajemen & Operasional PKBM');

            $modaInfo = $pk->is_wfh ? 'WFH (Daring)' : 'WFO (Kantor)';

            $stRaw = strtolower((string) $pk->status);
            if (in_array($stRaw, ['izin', 'sakit'], true)) {
                $statusKey = 'izin';
                $statusLabel = ucfirst($stRaw);
                $statusBadgeClass = 'bg-warning-light text-warning';
            } elseif ($pk->jam_selesai) {
                $statusKey = 'selesai';
                $statusLabel = 'Hadir Selesai';
                $statusBadgeClass = 'bg-success-light text-success';
            } else {
                $statusKey = 'proses';
                $statusLabel = 'Sedang Bertugas';
                $statusBadgeClass = 'bg-info-light text-info';
            }

            $jamMasuk = $pk->jam_mulai ? substr((string) $pk->jam_mulai, 0, 5) : '-';
            $jamPulang = $pk->jam_selesai ? substr((string) $pk->jam_selesai, 0, 5) : '-';

            $unified->push((object) [
                'id' => 'karyawan_'.$pk->id,
                'nama' => $pk->user?->nama_lengkap ?? 'Pengguna',
                'role_key' => $roleKey,
                'role_label' => $roleLabel,
                'role_badge_class' => $roleBadgeClass,
                'sub_info' => $subInfo,
                'moda_info' => $modaInfo,
                'jam_masuk' => $jamMasuk,
                'jam_pulang' => $jamPulang,
                'sort_time' => $pk->jam_mulai ? (string) $pk->jam_mulai : '00:00:00',
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_badge_class' => $statusBadgeClass,
                'foto_masuk_url' => $pk->foto_mulai ? $pk->foto_mulai_url : null,
                'foto_pulang_url' => $pk->foto_selesai ? $pk->foto_selesai_url : null,
                'lokasi_masuk' => ($pk->lokasi_mulai && $pk->lokasi_mulai !== '-') ? $pk->lokasi_mulai : null,
                'lokasi_pulang' => ($pk->lokasi_selesai && $pk->lokasi_selesai !== '-') ? $pk->lokasi_selesai : null,
                'titik_nama' => $pk->lokasiPresensi?->nama_lokasi ?? 'Kantor PKBM',
                'titik_lat' => $pk->lokasiPresensi?->latitude ?? '',
                'titik_lng' => $pk->lokasiPresensi?->longitude ?? '',
                'titik_radius' => $pk->lokasiPresensi?->radius_meter ?? '',
            ]);
        }

        $totalSelesai = $unified->where('status_key', 'selesai')->count();
        $totalProses = $unified->where('status_key', 'proses')->count();

        if ($roleFilter && in_array($roleFilter, ['tutor', 'murid', 'pegawai', 'magang'], true)) {
            $unified = $unified->where('role_key', $roleFilter);
        }

        if ($statusFilter && in_array($statusFilter, ['selesai', 'proses', 'izin'], true)) {
            $unified = $unified->where('status_key', $statusFilter);
        }

        $sorted = $unified->sortByDesc('sort_time')->values();

        return [
            'tanggal' => $tanggalStr,
            'hariNama' => $hariNama,
            'tanggalLabel' => $tanggalLabel,
            'isToday' => ($tanggalStr === $nowWib->toDateString()),
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'totalSemua' => $totalSemua,
            'totalTutor' => $totalTutor,
            'totalMurid' => $totalMurid,
            'totalPegawai' => $totalPegawai,
            'totalMagang' => $totalMagang,
            'totalSelesai' => $totalSelesai,
            'totalProses' => $totalProses,
            'records' => $sorted,
        ];
    }

    /**
     * Dapatkan rekapitulasi presensi tutor per periode bulan dan tahun.
     */
    public function getRekapTutorBulanan(int $bulan, int $tahun, ?int $tutorId = null, ?int $muridId = null): array
    {
        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();

        $hasJamMulai = Schema::hasColumn((new Presensi)->getTable(), 'jam_mulai');

        $baseQuery = Presensi::whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()]);
        if ($tutorId) {
            $baseQuery->where('tutor_id', $tutorId);
        }
        if ($muridId) {
            $baseQuery->where('murid_id', $muridId);
        }

        $allMonthPresensi = $baseQuery->get()->groupBy('tutor_id');

        $totalHadir = (clone $baseQuery)->whereNotNull('jam_selesai')->count();
        $totalSesi = (clone $baseQuery)->count();

        $hariKerja = 0;
        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            if ($cursor->dayOfWeek !== Carbon::SUNDAY) {
                $hariKerja++;
            }
            $cursor->addDay();
        }

        $tutorsQuery = Tutor::orderBy('nama_lengkap');
        if ($tutorId) {
            $tutorsQuery->where('id', $tutorId);
        }
        $tutors = $tutorsQuery->get();

        $rekapTutor = $tutors->map(function (Tutor $tutor) use ($allMonthPresensi, $hariKerja, $hasJamMulai) {
            $tutorRows = $allMonthPresensi->get($tutor->id, collect());

            $totalSesiTutor = $tutorRows->count();
            $hadirCount = $tutorRows->whereNotNull('jam_selesai')->count();

            $jamMengajar = 0;
            if ($hasJamMulai) {
                foreach ($tutorRows as $row) {
                    if ($row->jam_mulai && $row->jam_selesai) {
                        try {
                            $mulai = Carbon::parse($row->jam_mulai);
                            $selesai = Carbon::parse($row->jam_selesai);
                            if ($selesai->gt($mulai)) {
                                $jamMengajar += $mulai->diffInMinutes($selesai);
                            }
                        } catch (\Throwable) {
                        }
                    }
                }
            }

            $jamMengajarJam = round($jamMengajar / 60, 1);
            $pctHadir = $totalSesiTutor > 0 ? round($hadirCount / $totalSesiTutor * 100) : 0;

            return [
                'tutor' => $tutor,
                'total_sesi' => $totalSesiTutor,
                'hadir' => $hadirCount,
                'pct_hadir' => $pctHadir,
                'jam_mengajar' => $jamMengajarJam,
                'hari_kerja' => $hariKerja,
            ];
        })->filter(fn ($r) => $r['total_sesi'] > 0)
            ->sortByDesc('hadir')
            ->values();

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalHadir' => $totalHadir,
            'totalSesi' => $totalSesi,
            'totalTutorAktif' => $rekapTutor->count(),
            'rekapTutor' => $rekapTutor,
        ];
    }
}
