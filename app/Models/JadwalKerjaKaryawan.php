<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model JadwalKerjaKaryawan
 *
 * Mengelola penetapan jadwal kerja harian dan moda (WFO/WFH) spesifik per karyawan/magang per tanggal.
 */
class JadwalKerjaKaryawan extends Model
{
    use HasFactory;

    protected $table = 'jadwal_kerja_karyawan';

    protected $fillable = [
        'user_id',
        'tanggal',
        'jadwal_kerja_id',
        'moda_kerja',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => DateOnlyCast::class,
        ];
    }

    /**
     * Relasi ke pengguna (karyawan/magang) yang memiliki jadwal.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke shift kerja (opsional).
     */
    public function jadwalKerja(): BelongsTo
    {
        return $this->belongsTo(JadwalKerja::class, 'jadwal_kerja_id');
    }

    /**
     * Relasi ke administrator yang menetapkan penugasan jadwal.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Cek apakah jadwal ini berstatus Work From Home (WFH).
     */
    public function isWfh(): bool
    {
        return strtolower((string) $this->moda_kerja) === 'wfh';
    }

    /**
     * Cek apakah jadwal ini berstatus Work From Office (WFO).
     */
    public function isWfo(): bool
    {
        return strtolower((string) $this->moda_kerja) !== 'wfh';
    }
}
