<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    use HasFactory;

    protected $table = 'payroll_periods';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_REVIEW = 'review';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    public const STATUS_LOCKED = 'locked';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'periode_bulan',
        'status',
        'dibuat_oleh',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'dikunci_oleh',
        'dikunci_pada',
        'dipublikasi_oleh',
        'dipublikasi_pada',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'diverifikasi_pada' => 'datetime',
            'dikunci_pada' => 'datetime',
            'dipublikasi_pada' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (PayrollPeriod $period) {
            if ($period->isImmutable()) {
                throw new DomainException('Periode payroll yang sudah dikunci atau dipublikasikan tidak dapat dihapus.');
            }
        });
    }

    public function isImmutable(): bool
    {
        return in_array($this->status, [self::STATUS_LOCKED, self::STATUS_PUBLISHED], true);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class, 'period_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function pengunci(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikunci_oleh');
    }

    public function publikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dipublikasi_oleh');
    }

    public static function formatPeriodeBulan(int $bulan, int $tahun): string
    {
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2100, $tahun));

        return sprintf('%04d-%02d', $tahun, $bulan);
    }
}
