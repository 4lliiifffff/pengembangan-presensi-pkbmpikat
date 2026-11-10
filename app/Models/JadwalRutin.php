<?php

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalRutin extends Model
{
    use HasFactory;

    protected $table = 'jadwal_rutin';

    public const HARI_LABELS = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    protected $fillable = [
        'murid_id',
        'siswa_id',
        'tutor_id',
        'kategori_tutorial_id',
        'jadwal_kerja_id',
        'lokasi_presensi_id',
        'hari',
        'jam_masuk',
        'jam_pulang',
        'durasi_jam',
        'is_active',
        'berlaku_mulai',
        'berlaku_sampai',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'durasi_jam' => 'decimal:2',
            'is_active' => 'boolean',
            'berlaku_mulai' => DateOnlyCast::class,
            'berlaku_sampai' => DateOnlyCast::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (JadwalRutin $rutin) {
            if (! empty($rutin->attributes['jam_masuk']) && strlen((string) $rutin->attributes['jam_masuk']) === 5) {
                $rutin->attributes['jam_masuk'] .= ':00';
            }
            if (! empty($rutin->attributes['jam_pulang']) && strlen((string) $rutin->attributes['jam_pulang']) === 5) {
                $rutin->attributes['jam_pulang'] .= ':00';
            }
        });

        static::creating(function (JadwalRutin $rutin) {
            if (empty($rutin->attributes['murid_id']) && ! empty($rutin->attributes['siswa_id'])) {
                $rutin->attributes['murid_id'] = $rutin->attributes['siswa_id'];
            }
            unset($rutin->attributes['siswa_id']);
        });

        static::updating(function (JadwalRutin $rutin) {
            if (empty($rutin->attributes['murid_id']) && ! empty($rutin->attributes['siswa_id'])) {
                $rutin->attributes['murid_id'] = $rutin->attributes['siswa_id'];
            }
            unset($rutin->attributes['siswa_id']);
        });
    }

    public function getSiswaIdAttribute()
    {
        return $this->attributes['murid_id'] ?? ($this->attributes['siswa_id'] ?? null);
    }

    public function setSiswaIdAttribute($value): void
    {
        $this->attributes['murid_id'] = $value;
    }

    // ── Relationships ──────────────────────────────────────────────────────────

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->murid();
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    public function kategoriTutorial(): BelongsTo
    {
        return $this->belongsTo(KategoriTutorial::class);
    }

    public function jadwalKerja(): BelongsTo
    {
        return $this->belongsTo(JadwalKerja::class);
    }

    public function lokasiPresensi(): BelongsTo
    {
        return $this->belongsTo(LokasiPresensi::class, 'lokasi_presensi_id');
    }

    public function jadwalSesis(): HasMany
    {
        return $this->hasMany(JadwalSesi::class, 'jadwal_rutin_id');
    }

    // ── Scopes ─────────────────────────────────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeByHari(Builder $query, string $hari): Builder
    {
        return $query->where('hari', strtolower($hari));
    }

    public function scopeForMurid(Builder $query, int $muridId): Builder
    {
        return $query->where(function ($q) use ($muridId) {
            $q->where('murid_id', $muridId)->orWhere('siswa_id', $muridId);
        });
    }

    public function scopeForSiswa(Builder $query, int $siswaId): Builder
    {
        return $this->scopeForMurid($query, $siswaId);
    }

    public function scopeForTutor(Builder $query, int $tutorId): Builder
    {
        return $query->where('tutor_id', $tutorId);
    }

    // ── Accessors & Helpers ────────────────────────────────────────────────────

    public function getNamaHariLabelAttribute(): string
    {
        return ucfirst(strtolower($this->hari));
    }

    public function getJamMasukFormattedAttribute(): string
    {
        return substr((string) $this->jam_masuk, 0, 5);
    }

    public function getJamPulangFormattedAttribute(): string
    {
        return substr((string) $this->jam_pulang, 0, 5);
    }

    public function getRentangJamLabelAttribute(): string
    {
        return $this->jam_masuk_formatted.' - '.$this->jam_pulang_formatted.' WIB';
    }

    /**
     * Konversi index ISO day of week (1 = Monday ... 7 = Sunday) ke string hari.
     */
    public static function isoToHariName(int $isoDay): string
    {
        return match ($isoDay) {
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            7 => 'minggu',
            default => 'senin',
        };
    }

    /**
     * Konversi string hari ke ISO day of week (1 = Monday ... 7 = Sunday).
     */
    public static function hariNameToIso(string $hari): int
    {
        return match (strtolower(trim($hari))) {
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            'sabtu' => 6,
            'minggu' => 7,
            default => 1,
        };
    }
}
