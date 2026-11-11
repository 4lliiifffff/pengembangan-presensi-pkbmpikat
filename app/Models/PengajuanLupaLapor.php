<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model PengajuanLupaLapor - Pengajuan Lupa Lapor (Retroactive Attendance Request)
 *
 * Model ini merepresentasikan pengajuan presensi susulan/retroaktif oleh Tutor
 * ketika mereka lupa melakukan presensi digital pada hari mengajar.
 *
 * ALUR WORKFLOW:
 *   1. Tutor mengajukan -> status 'pending'
 *   2. Kepala Sekolah meninjau (Setujui / Tolak)
 *   3. Jika 'disetujui' -> Otomatis merekam (upsert) data presensi di tabel 'presensis'
 */
class PengajuanLupaLapor extends Model
{
    /**
     * Nama tabel eksplisit dalam Bahasa Indonesia baku.
     *
     * @var string
     */
    protected $table = 'pengajuan_lupa_lapor';

    /**
     * Kolom yang boleh diisi secara massal (Mass Assignment Whitelist).
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',        // ID user yang mengajukan (Tutor, Magang, Karyawan)
        'role',           // Peran pemohon ('tutor', 'magang', 'karyawan')
        'tutor_id',       // ID tutor (opsional jika pemohon magang)
        'murid_id',       // ID murid yang diajar (opsional jika pemohon magang)
        'siswa_id',       // Legacy compatibility
        'tanggal',        // Tanggal mengajar/piket retroaktif
        'jam_mulai',      // Jam mulai (format HH:MM)
        'jam_selesai',    // Jam selesai (format HH:MM)
        'alasan',         // Alasan lupa lapor
        'foto_bukti',     // Path berkas bukti lampiran/foto presensi
        'status',         // Status persetujuan: 'pending', 'disetujui', 'ditolak'
        'catatan_kepsek', // Catatan/alasan tanggapan dari verifikator (Admin / Kepsek)
        'verifikator_id', // ID user admin/kepsek yang memverifikasi
    ];

    /**
     * Relasi: Pengajuan dimiliki oleh satu User akun (BelongsTo).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi: Verifikator keputusan pengajuan (BelongsTo User).
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }

    /**
     * Helper accessor URL foto bukti pengajuan jika ada.
     */
    public function getFotoBuktiUrlAttribute(): ?string
    {
        if (! $this->foto_bukti) {
            return null;
        }

        if (str_starts_with($this->foto_bukti, 'http://') || str_starts_with($this->foto_bukti, 'https://')) {
            return $this->foto_bukti;
        }

        return asset('storage/'.$this->foto_bukti);
    }

    protected static function booted(): void
    {
        static::creating(function (PengajuanLupaLapor $pengajuan) {
            if (empty($pengajuan->attributes['murid_id']) && ! empty($pengajuan->attributes['siswa_id'])) {
                $pengajuan->attributes['murid_id'] = $pengajuan->attributes['siswa_id'];
            }
            unset($pengajuan->attributes['siswa_id']);
        });

        static::updating(function (PengajuanLupaLapor $pengajuan) {
            if (isset($pengajuan->attributes['siswa_id'])) {
                if (empty($pengajuan->attributes['murid_id']) && ! empty($pengajuan->attributes['siswa_id'])) {
                    $pengajuan->attributes['murid_id'] = $pengajuan->attributes['siswa_id'];
                }
                unset($pengajuan->attributes['siswa_id']);
            }
        });
    }

    public function getSiswaIdAttribute(): ?int
    {
        return $this->attributes['murid_id'] ?? null;
    }

    public function setSiswaIdAttribute($value): void
    {
        $this->attributes['murid_id'] = $value;
    }

    /**
     * Relasi: Pengajuan dimiliki oleh satu Tutor (BelongsTo).
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * Relasi: Pengajuan terkait dengan satu Murid (BelongsTo).
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Alias relasi murid untuk backward compatibility.
     */
    public function siswa(): BelongsTo
    {
        return $this->murid();
    }

    /**
     * Relasi ke data Presensi tutor hasil sinkronisasi lupa lapor.
     */
    public function presensis(): HasMany
    {
        return $this->hasMany(Presensi::class, 'pengajuan_lupa_lapor_id');
    }

    /**
     * Relasi ke data PresensiKaryawan hasil sinkronisasi lupa lapor magang/karyawan.
     */
    public function presensiKaryawans(): HasMany
    {
        return $this->hasMany(PresensiKaryawan::class, 'pengajuan_lupa_lapor_id');
    }
}
