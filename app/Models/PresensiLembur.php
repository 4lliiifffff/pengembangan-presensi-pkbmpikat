<?php

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PresensiLembur extends Model
{
    use HasFactory;

    protected $table = 'presensi_lembur';

    protected $fillable = [
        'kegiatan_lembur_id',
        'user_id',
        'tgl_presensi',
        'jam_masuk',
        'jam_keluar',
        'nominal_honor_sesi',
        'foto_bukti',
        'catatan_kegiatan',
        'status_verifikasi',
        'verifikator_id',
        'diverifikasi_pada',
        'catatan_verifikator',
    ];

    protected function casts(): array
    {
        return [
            'tgl_presensi' => DateOnlyCast::class,
            'nominal_honor_sesi' => 'float',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function kegiatanLembur(): BelongsTo
    {
        return $this->belongsTo(KegiatanLembur::class, 'kegiatan_lembur_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class, 'presensi_lembur_id');
    }

    public function isDisetujui(): bool
    {
        return $this->status_verifikasi === 'disetujui';
    }

    public function isMenunggu(): bool
    {
        return $this->status_verifikasi === 'menunggu';
    }

    public function isDitolak(): bool
    {
        return $this->status_verifikasi === 'ditolak';
    }
}
