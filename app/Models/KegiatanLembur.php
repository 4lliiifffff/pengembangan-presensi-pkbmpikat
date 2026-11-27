<?php

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KegiatanLembur extends Model
{
    use HasFactory;

    protected $table = 'kegiatan_lembur';

    protected $fillable = [
        'kategori_lembur_id',
        'penyelenggara_id',
        'judul_kegiatan',
        'deskripsi',
        'tgl_kegiatan',
        'jam_mulai',
        'jam_selesai',
        'tipe_kegiatan',
        'nominal_per_sesi',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tgl_kegiatan' => DateOnlyCast::class,
            'nominal_per_sesi' => 'float',
        ];
    }

    public function kategoriLembur(): BelongsTo
    {
        return $this->belongsTo(KategoriLembur::class, 'kategori_lembur_id');
    }

    public function penyelenggara(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyelenggara_id');
    }

    public function presensiLemburs(): HasMany
    {
        return $this->hasMany(PresensiLembur::class, 'kegiatan_lembur_id');
    }
}
