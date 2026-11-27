<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    use HasFactory;

    protected $table = 'payroll_items';

    protected $fillable = [
        'period_id',
        'user_id',
        'jenis_item',
        'tutor_id',
        'murid_id',
        'presensi_lembur_id',
        'kode_pertemuan',
        'tgl_presensi',
        'kategori',
        'jumlah_sesi',
        'total_jam',
        'tarif',
        'nominal',
        'keterangan',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_sesi' => 'integer',
            'total_jam' => 'float',
            'tarif' => 'float',
            'nominal' => 'float',
            'snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $guardMutation = function (PayrollItem $item) {
            $period = $item->relationLoaded('period')
                ? $item->period
                : PayrollPeriod::find($item->period_id);

            if ($period && $period->isImmutable()) {
                throw new DomainException('Item payroll tidak dapat ditambahkan, diubah, atau dihapus setelah periode dikunci (locked) atau dipublikasikan (published). Gunakan prosedur koreksi tercatat.');
            }
        };

        static::creating($guardMutation);
        static::updating($guardMutation);
        static::deleting($guardMutation);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'period_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function presensiLembur(): BelongsTo
    {
        return $this->belongsTo(PresensiLembur::class, 'presensi_lembur_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'tutor_id');
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }
}
