<?php

namespace App\Services;

use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PresensiLembur;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LemburService
{
    /**
     * Buat agenda kegiatan rapat resmi bersama dan daftarkan peserta undangan.
     */
    public function createKegiatanRapat(array $data, int $penyelenggaraId): KegiatanLembur
    {
        return DB::transaction(function () use ($data, $penyelenggaraId) {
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
                'tgl_kegiatan' => $data['tgl_kegiatan'] ?? Carbon::now('Asia/Jakarta')->toDateString(),
                'jam_mulai' => $data['jam_mulai'] ?? null,
                'jam_selesai' => $data['jam_selesai'] ?? null,
                'tipe_kegiatan' => $data['tipe_kegiatan'] ?? 'rapat',
                'nominal_per_sesi' => $nominal,
                'status' => 'terjadwal',
            ]);

            // Jika ada daftar peserta yang langsung diundang
            if (! empty($data['peserta_ids']) && is_array($data['peserta_ids'])) {
                foreach ($data['peserta_ids'] as $uId) {
                    PresensiLembur::create([
                        'kegiatan_lembur_id' => $kegiatan->id,
                        'user_id' => (int) $uId,
                        'tgl_presensi' => $kegiatan->tgl_kegiatan,
                        'jam_masuk' => $kegiatan->jam_mulai,
                        'jam_keluar' => $kegiatan->jam_selesai,
                        'nominal_honor_sesi' => $nominal,
                        'status_verifikasi' => 'disetujui',
                        'verifikator_id' => $penyelenggaraId,
                        'diverifikasi_pada' => Carbon::now('Asia/Jakarta'),
                        'catatan_kegiatan' => 'Undangan resmi kegiatan: '.$kegiatan->judul_kegiatan,
                    ]);
                }
            }

            return $kegiatan;
        });
    }

    /**
     * Check-in presensi pada sesi rapat/kegiatan bersama oleh peserta.
     */
    public function checkInRapat(
        KegiatanLembur $kegiatan,
        User $user,
        ?string $fotoBukti = null,
        ?string $catatan = null
    ): PresensiLembur {
        $existing = PresensiLembur::where('kegiatan_lembur_id', $kegiatan->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing && $existing->status_verifikasi === 'disetujui') {
            throw new DomainException('Anda sudah tercatat hadir pada agenda rapat ini.');
        }

        $nowWib = Carbon::now('Asia/Jakarta');

        if ($existing) {
            $existing->update([
                'jam_masuk' => $existing->jam_masuk ?: $nowWib->toTimeString(),
                'foto_bukti' => $fotoBukti ?: $existing->foto_bukti,
                'catatan_kegiatan' => $catatan ?: $existing->catatan_kegiatan,
                'status_verifikasi' => 'disetujui',
                'diverifikasi_pada' => $nowWib,
            ]);

            return $existing;
        }

        return PresensiLembur::create([
            'kegiatan_lembur_id' => $kegiatan->id,
            'user_id' => $user->id,
            'tgl_presensi' => $kegiatan->tgl_kegiatan ?: $nowWib->toDateString(),
            'jam_masuk' => $nowWib->toTimeString(),
            'nominal_honor_sesi' => $kegiatan->nominal_per_sesi,
            'foto_bukti' => $fotoBukti,
            'catatan_kegiatan' => $catatan ?: 'Hadir sesi rapat: '.$kegiatan->judul_kegiatan,
            'status_verifikasi' => 'disetujui',
            'verifikator_id' => $kegiatan->penyelenggara_id,
            'diverifikasi_pada' => $nowWib,
        ]);
    }

    /**
     * Pengajuan lembur mandiri / piket khusus oleh staf atau tutor.
     */
    public function submitPengajuanLemburMandiri(User $user, array $data): PresensiLembur
    {
        $kategoriId = (int) ($data['kategori_lembur_id'] ?? 0);
        $kategori = KategoriLembur::findOrFail($kategoriId);

        $nominal = isset($data['nominal_honor_sesi']) && is_numeric($data['nominal_honor_sesi'])
            ? (float) $data['nominal_honor_sesi']
            : (float) $kategori->nominal_default;

        return PresensiLembur::create([
            'kegiatan_lembur_id' => $data['kegiatan_lembur_id'] ?? null,
            'user_id' => $user->id,
            'tgl_presensi' => $data['tgl_presensi'] ?? Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_masuk' => $data['jam_masuk'] ?? null,
            'jam_keluar' => $data['jam_keluar'] ?? null,
            'nominal_honor_sesi' => $nominal,
            'foto_bukti' => $data['foto_bukti'] ?? null,
            'catatan_kegiatan' => $data['catatan_kegiatan'] ?? ($data['judul_kegiatan'] ?? $kategori->nama_kategori),
            'status_verifikasi' => 'menunggu',
        ]);
    }

    /**
     * Verifikasi (setujui / tolak) pengajuan lembur mandiri oleh pimpinan/admin.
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

        $presensi->update([
            'status_verifikasi' => $status,
            'verifikator_id' => $verifikatorId,
            'diverifikasi_pada' => Carbon::now('Asia/Jakarta'),
            'catatan_verifikator' => $catatan,
        ]);

        return $presensi;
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
