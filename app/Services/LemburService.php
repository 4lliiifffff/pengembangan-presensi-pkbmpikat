<?php

namespace App\Services;

use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PayrollPeriod;
use App\Models\PresensiLembur;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LemburService
{
    /**
     * Periksa apakah periode payroll untuk tanggal tertentu sudah dikunci (locked/published).
     */
    protected function assertPayrollPeriodMutable(string $dateStr): void
    {
        if (! Schema::hasTable('payroll_periods')) {
            return;
        }

        $dt = Carbon::parse($dateStr);
        $periodeBulan = PayrollPeriod::formatPeriodeBulan($dt->month, $dt->year);
        $period = PayrollPeriod::where('periode_bulan', $periodeBulan)->first();

        if ($period && $period->isImmutable()) {
            throw new DomainException("Periode payroll {$periodeBulan} sudah berstatus {$period->status}. Data lembur pada bulan ini tidak dapat diubah.");
        }
    }

    /**
     * Buat agenda kegiatan rapat resmi bersama dan daftarkan peserta undangan (status menunggu check-in).
     */
    public function createKegiatanRapat(array $data, int $penyelenggaraId): KegiatanLembur
    {
        $tglKegiatan = (string) ($data['tgl_kegiatan'] ?? Carbon::now('Asia/Jakarta')->toDateString());
        $this->assertPayrollPeriodMutable($tglKegiatan);

        return DB::transaction(function () use ($data, $penyelenggaraId, $tglKegiatan) {
            $kategoriId = (int) ($data['kategori_lembur_id'] ?? 0);
            $kategori = KategoriLembur::findOrFail($kategoriId);

            $nominal = isset($data['nominal_per_sesi']) && is_numeric($data['nominal_per_sesi'])
                ? (float) $data['nominal_per_sesi']
                : (float) $kategori->nominal_default;

            $kegiatan = KegiatanLembur::create([
                'kategori_lembur_id' => $kategori->id,
                'penyelenggara_id' => $penyelenggaraId,
                'judul_kegiatan' => (string) $data['judul_kegiatan'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'tgl_kegiatan' => $tglKegiatan,
                'jam_mulai' => $data['jam_mulai'] ?? null,
                'jam_selesai' => $data['jam_selesai'] ?? null,
                'tipe_kegiatan' => $data['tipe_kegiatan'] ?? 'rapat',
                'nominal_per_sesi' => $nominal,
                'status' => 'terjadwal',
            ]);

            // Daftarkan peserta undangan (deduplikasi + filter hanya role yang berhak: admin, kepala_sekolah, tutor)
            if (! empty($data['peserta_ids']) && is_array($data['peserta_ids'])) {
                $uniqueIds = array_values(array_unique(array_map('intval', $data['peserta_ids'])));
                $eligibleIds = User::whereIn('id', $uniqueIds)
                    ->whereIn('role', ['admin', 'kepala_sekolah', 'tutor'])
                    ->where('is_active', 1)
                    ->pluck('id');

                foreach ($eligibleIds as $uId) {
                    PresensiLembur::create([
                        'kegiatan_lembur_id' => $kegiatan->id,
                        'user_id' => (int) $uId,
                        'tgl_presensi' => $kegiatan->tgl_kegiatan,
                        'jam_masuk' => null,
                        'jam_keluar' => null,
                        'nominal_honor_sesi' => $nominal,
                        'status_verifikasi' => 'menunggu',
                        'catatan_kegiatan' => 'Undangan resmi kegiatan: '.$kegiatan->judul_kegiatan,
                    ]);
                }
            }

            return $kegiatan;
        });
    }

    /**
     * Check-in presensi pada sesi rapat/kegiatan bersama oleh peserta secara atomik.
     */
    public function checkInRapat(
        KegiatanLembur $kegiatan,
        User $user,
        ?string $fotoBukti = null,
        ?string $catatan = null
    ): PresensiLembur {
        if (! in_array($user->role, ['admin', 'kepala_sekolah', 'tutor'], true)) {
            throw new DomainException('Peran akun Anda tidak diizinkan mengikuti presensi lembur/rapat.');
        }

        if (in_array($kegiatan->status, ['dibatalkan', 'draft'], true)) {
            throw new DomainException('Agenda rapat ini tidak aktif atau telah dibatalkan.');
        }

        $tglKegiatan = is_string($kegiatan->tgl_kegiatan)
            ? $kegiatan->tgl_kegiatan
            : Carbon::parse($kegiatan->tgl_kegiatan)->toDateString();

        $this->assertPayrollPeriodMutable($tglKegiatan);

        return DB::transaction(function () use ($kegiatan, $user, $fotoBukti, $catatan, $tglKegiatan) {
            $existing = PresensiLembur::where('kegiatan_lembur_id', $kegiatan->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status_verifikasi === 'disetujui') {
                throw new DomainException('Anda sudah tercatat hadir pada agenda rapat ini.');
            }

            // Jika agenda memiliki daftar undangan spesifik (sudah ada peserta terdaftar), pastikan user termasuk undangan
            if (! $existing) {
                $hasSpecificInvitees = PresensiLembur::where('kegiatan_lembur_id', $kegiatan->id)
                    ->where('status_verifikasi', 'menunggu')
                    ->exists();

                if ($hasSpecificInvitees) {
                    throw new DomainException('Anda tidak terdaftar sebagai peserta undangan pada agenda rapat ini.');
                }
            }

            $nowWib = Carbon::now('Asia/Jakarta');

            if ($existing) {
                $existing->update([
                    'jam_masuk' => $existing->jam_masuk ?: $nowWib->toTimeString(),
                    'jam_keluar' => $existing->jam_keluar ?: $kegiatan->jam_selesai,
                    'foto_bukti' => $fotoBukti ?: $existing->foto_bukti,
                    'catatan_kegiatan' => $catatan ?: $existing->catatan_kegiatan,
                    'status_verifikasi' => 'disetujui',
                    'verifikator_id' => $kegiatan->penyelenggara_id,
                    'diverifikasi_pada' => $nowWib,
                ]);

                return $existing->fresh();
            }

            return PresensiLembur::create([
                'kegiatan_lembur_id' => $kegiatan->id,
                'user_id' => $user->id,
                'tgl_presensi' => $tglKegiatan ?: $nowWib->toDateString(),
                'jam_masuk' => $nowWib->toTimeString(),
                'jam_keluar' => $kegiatan->jam_selesai,
                'nominal_honor_sesi' => $kegiatan->nominal_per_sesi,
                'foto_bukti' => $fotoBukti,
                'catatan_kegiatan' => $catatan ?: 'Hadir sesi rapat: '.$kegiatan->judul_kegiatan,
                'status_verifikasi' => 'disetujui',
                'verifikator_id' => $kegiatan->penyelenggara_id,
                'diverifikasi_pada' => $nowWib,
            ]);
        });
    }

    /**
     * Pengajuan lembur mandiri / piket khusus oleh staf atau tutor.
     */
    public function submitPengajuanLemburMandiri(User $user, array $data): PresensiLembur
    {
        $tglPresensi = (string) ($data['tgl_presensi'] ?? Carbon::now('Asia/Jakarta')->toDateString());
        $this->assertPayrollPeriodMutable($tglPresensi);

        $kategoriId = (int) ($data['kategori_lembur_id'] ?? 0);
        $kategori = KategoriLembur::findOrFail($kategoriId);

        $nominal = isset($data['nominal_honor_sesi']) && is_numeric($data['nominal_honor_sesi'])
            ? (float) $data['nominal_honor_sesi']
            : (float) $kategori->nominal_default;

        return PresensiLembur::create([
            'kegiatan_lembur_id' => $data['kegiatan_lembur_id'] ?? null,
            'user_id' => $user->id,
            'tgl_presensi' => $tglPresensi,
            'jam_masuk' => $data['jam_masuk'] ?? null,
            'jam_keluar' => $data['jam_keluar'] ?? null,
            'nominal_honor_sesi' => $nominal,
            'foto_bukti' => $data['foto_bukti'] ?? null,
            'catatan_kegiatan' => $data['catatan_kegiatan'] ?? ($data['judul_kegiatan'] ?? $kategori->nama_kategori),
            'status_verifikasi' => 'menunggu',
        ]);
    }

    /**
     * Verifikasi (setujui / tolak) pengajuan lembur mandiri oleh pimpinan/admin secara atomik & idempotent.
     */
    public function verifikasiPresensiLembur(
        PresensiLembur $presensi,
        string $status,
        int $verifikatorId,
        ?string $catatan = null
    ): PresensiLembur {
        if (! in_array($status, ['disetujui', 'ditolak'], true)) {
            throw new DomainException('Status verifikasi tidak valid.');
        }

        return DB::transaction(function () use ($presensi, $status, $verifikatorId, $catatan) {
            $locked = PresensiLembur::whereKey($presensi->id)->lockForUpdate()->firstOrFail();

            if ($locked->status_verifikasi !== 'menunggu') {
                throw new DomainException("Pengajuan lembur ini sudah diverifikasi sebelumnya ({$locked->status_verifikasi}).");
            }

            if ((int) $locked->user_id === $verifikatorId) {
                throw new DomainException('Anda tidak dapat memverifikasi pengajuan lembur milik Anda sendiri.');
            }

            $tglPresensi = is_string($locked->tgl_presensi)
                ? $locked->tgl_presensi
                : Carbon::parse($locked->tgl_presensi)->toDateString();

            $this->assertPayrollPeriodMutable($tglPresensi);

            $locked->update([
                'status_verifikasi' => $status,
                'verifikator_id' => $verifikatorId,
                'diverifikasi_pada' => Carbon::now('Asia/Jakarta'),
                'catatan_verifikator' => $catatan,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Batalkan agenda kegiatan rapat yang belum terkunci di payroll.
     */
    public function batalkanKegiatan(KegiatanLembur $kegiatan, int $userId, ?string $alasan = null): KegiatanLembur
    {
        $tglKegiatan = is_string($kegiatan->tgl_kegiatan)
            ? $kegiatan->tgl_kegiatan
            : Carbon::parse($kegiatan->tgl_kegiatan)->toDateString();

        $this->assertPayrollPeriodMutable($tglKegiatan);

        return DB::transaction(function () use ($kegiatan, $userId, $alasan) {
            $locked = KegiatanLembur::whereKey($kegiatan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'dibatalkan') {
                throw new DomainException('Agenda kegiatan ini sudah dibatalkan sebelumnya.');
            }

            $locked->update(['status' => 'dibatalkan']);

            PresensiLembur::where('kegiatan_lembur_id', $locked->id)
                ->update([
                    'status_verifikasi' => 'ditolak',
                    'verifikator_id' => $userId,
                    'diverifikasi_pada' => Carbon::now('Asia/Jakarta'),
                    'catatan_verifikator' => $alasan ?: 'Agenda rapat dibatalkan oleh penyelenggara.',
                ]);

            return $locked->fresh();
        });
    }

    /**
     * Dapatkan seluruh sesi lembur & rapat yang disetujui untuk seorang user dalam periode tanggal tertentu.
     */
    public function getApprovedLemburForUserInPeriod(int $userId, Carbon $startDate, Carbon $endDate): Collection
    {
        return PresensiLembur::with(['kegiatanLembur.kategoriLembur'])
            ->where('user_id', $userId)
            ->where('status_verifikasi', 'disetujui')
            ->whereBetween('tgl_presensi', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('tgl_presensi')
            ->orderBy('id')
            ->get();
    }
}
