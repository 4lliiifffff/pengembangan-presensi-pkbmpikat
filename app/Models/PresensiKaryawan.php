<?php

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresensiKaryawan extends Model
{
    protected $table = 'presensi_karyawan';

    protected $fillable = [
        'user_id',
        'tgl_presensi',
        'jam_mulai',
        'jam_selesai',
        'foto_mulai',
        'foto_selesai',
        'lokasi_mulai',
        'lokasi_selesai',
        'lokasi_akurasi',
        'is_mocked',
        'koordinat_mulai',
        'koordinat_selesai',
        'jarak_meter',
        'lokasi_presensi_id',
        'jadwal_kerja_id',
        'pengajuan_lupa_lapor_id',
        'pengajuan_izin_sakit_id',
        'shift',
        'shift_nama',
        'status',
        'status_kehadiran',
        'menit_terlambat',
        'menit_keterlambatan',
        'durasi_kerja_menit',
        'is_wfh',
        'catatan_wfh',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'is_wfh' => 'boolean',
            'tgl_presensi' => DateOnlyCast::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lokasiPresensi(): BelongsTo
    {
        return $this->belongsTo(LokasiPresensi::class, 'lokasi_presensi_id');
    }

    public function jadwalKerja(): BelongsTo
    {
        return $this->belongsTo(JadwalKerja::class, 'jadwal_kerja_id');
    }

    public function pengajuanLupaLapor(): BelongsTo
    {
        return $this->belongsTo(PengajuanLupaLapor::class, 'pengajuan_lupa_lapor_id');
    }

    public function pengajuanIzinSakit(): BelongsTo
    {
        return $this->belongsTo(PengajuanIzinSakit::class, 'pengajuan_izin_sakit_id');
    }

    /**
     * Accessor: Mengembalikan URL foto masuk dengan backward compatibility.
     */
    public function getFotoMulaiUrlAttribute(): ?string
    {
        if (! $this->foto_mulai) {
            return null;
        }

        if (str_starts_with($this->foto_mulai, 'http://') || str_starts_with($this->foto_mulai, 'https://')) {
            return $this->foto_mulai;
        }

        if (str_starts_with($this->foto_mulai, 'storage/')) {
            return asset($this->foto_mulai);
        }

        if (file_exists(public_path($this->foto_mulai))) {
            return asset($this->foto_mulai);
        }

        return asset('storage/'.ltrim($this->foto_mulai, '/'));
    }

    /**
     * Accessor: Mengembalikan URL foto pulang dengan backward compatibility.
     */
    public function getFotoSelesaiUrlAttribute(): ?string
    {
        if (! $this->foto_selesai) {
            return null;
        }

        if (str_starts_with($this->foto_selesai, 'http://') || str_starts_with($this->foto_selesai, 'https://')) {
            return $this->foto_selesai;
        }

        if (str_starts_with($this->foto_selesai, 'storage/')) {
            return asset($this->foto_selesai);
        }

        if (file_exists(public_path($this->foto_selesai))) {
            return asset($this->foto_selesai);
        }

        return asset('storage/'.ltrim($this->foto_selesai, '/'));
    }
}
