<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PengaturanPresensi extends Model
{
    protected $table = 'pengaturan_presensi';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'earliest_minutes',
        'tolerance_minutes',
        'early_checkout_minutes',
        'min_duration_minutes',
        'strict_schedule_gating',
        'keterangan',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'earliest_minutes' => 'integer',
            'tolerance_minutes' => 'integer',
            'early_checkout_minutes' => 'integer',
            'min_duration_minutes' => 'integer',
            'strict_schedule_gating' => 'boolean',
        ];
    }

    /**
     * Relasi ke user admin terakhir yang memperbarui pengaturan.
     */
    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Ambil record pengaturan presensi aktif dari database (jika sudah tersedia).
     */
    public static function current(): ?self
    {
        try {
            if (! Schema::hasTable('pengaturan_presensi')) {
                return null;
            }

            return static::query()->latest('id')->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Ambil nilai konfigurasi waktu presensi terstandarisasi (DB dengan fallback ke config/presensi_sk.php).
     *
     * @return array{
     *     earliest_minutes: int,
     *     tolerance_minutes: int,
     *     early_checkout_minutes: int,
     *     min_duration_minutes: int,
     *     strict_schedule_gating: bool,
     *     has_db_record: bool
     * }
     */
    public static function getSettings(): array
    {
        $record = static::current();

        if ($record) {
            return [
                'earliest_minutes' => (int) $record->earliest_minutes,
                'tolerance_minutes' => (int) $record->tolerance_minutes,
                'early_checkout_minutes' => (int) $record->early_checkout_minutes,
                'min_duration_minutes' => (int) $record->min_duration_minutes,
                'strict_schedule_gating' => (bool) $record->strict_schedule_gating,
                'has_db_record' => true,
            ];
        }

        return [
            'earliest_minutes' => (int) config('presensi_sk.earliest_minutes', 30),
            'tolerance_minutes' => (int) config('presensi_sk.tolerance_minutes', 30),
            'early_checkout_minutes' => (int) config('presensi_sk.early_checkout_minutes', 10),
            'min_duration_minutes' => (int) config('presensi_sk.min_duration_minutes', 60),
            'strict_schedule_gating' => (bool) config('presensi_sk.strict_schedule_gating', true),
            'has_db_record' => false,
        ];
    }
}
