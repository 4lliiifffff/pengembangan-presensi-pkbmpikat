<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriLembur extends Model
{
    use HasFactory;

    protected $table = 'kategori_lembur';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'nominal_default',
        'keterangan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'nominal_default' => 'float',
            'is_aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function kegiatanLemburs(): HasMany
    {
        return $this->hasMany(KegiatanLembur::class, 'kategori_lembur_id');
    }
}
