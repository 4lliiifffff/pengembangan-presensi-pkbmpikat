<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Model User - Pengguna Sistem (Akun Login)
 *
 * Model ini merepresentasikan akun pengguna yang dapat masuk ke dalam sistem.
 * Satu User dapat memiliki satu profil detail berdasarkan perannya (admin/tutor/kepala_sekolah).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Kolom yang boleh diisi secara massal (Mass Assignment Whitelist).
     * Melindungi dari serangan Mass Assignment di mana penyerang bisa menyisipkan
     * field berbahaya seperti 'role' atau 'is_admin' melalui form yang tidak aman.
     *
     * @var list<string>
     */
    protected $fillable = [
        'simpikat_id',  // ID pengguna di sistem SIMPIKAT (jangkar permanen)
        'username',     // Nama pengguna untuk login
        'nik',          // Nomor Induk Karyawan / Universal Identifier
        'nama_lengkap', // Nama lengkap pengguna
        'email',        // Alamat email pengguna
        'password',     // Password (akan di-hash otomatis oleh cast 'hashed')
        'role',         // Peran: 'admin', 'tutor', 'kepala_sekolah'
        'no_hp',        // Nomor handphone (opsional)
        'foto',         // Path foto profil (relatif dari storage/app/public/, misal: 'foto_karyawan/...')
        'is_active',    // Status akun: 1=aktif, 0=nonaktif
        'honor_harian', // Honor kehadiran harian pegawai/pimpinan (default: Rp. 25.000)
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi ke JSON/array.
     * Mencegah data sensitif bocor ke response API atau view.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',      // Tidak boleh tampil di response apapun
        'remember_token', // Token "ingat saya" - sensitif untuk keamanan sesi
    ];

    /**
     * Relasi: User memiliki satu profil Admin (One-to-One / HasOne).
     * Hanya berlaku jika user memiliki role = 'admin'.
     */
    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class);
    }

    /**
     * Relasi: User memiliki satu profil Tutor (One-to-One / HasOne).
     * Hanya berlaku jika user memiliki role = 'tutor'.
     * Digunakan untuk mengakses detail tutor: $user->tutor->jabatan
     */
    public function tutor(): HasOne
    {
        return $this->hasOne(Tutor::class);
    }

    /**
     * Relasi: User memiliki satu profil Kepala Sekolah (One-to-One / HasOne).
     * Hanya berlaku jika user memiliki role = 'kepala_sekolah'.
     */
    public function kepala_sekolah(): HasOne
    {
        return $this->hasOne(KepalaSekolah::class);
    }

    public function kepalaSekolah(): HasOne
    {
        return $this->hasOne(KepalaSekolah::class);
    }

    /**
     * Relasi: User memiliki satu profil Mahasiswa Magang (One-to-One / HasOne).
     * Hanya berlaku jika user memiliki role = 'magang'.
     */
    public function magang(): HasOne
    {
        return $this->hasOne(Magang::class);
    }

    /**
     * Relasi: User memiliki satu profil Murid (One-to-One / HasOne).
     * Hanya berlaku jika user memiliki role = 'murid' (atau 'siswa' legacy).
     */
    public function murid(): HasOne
    {
        return $this->hasOne(Murid::class, 'user_id');
    }

    /**
     * Alias relasi murid untuk backward compatibility.
     */
    public function siswa(): HasOne
    {
        return $this->murid();
    }

    /**
     * Relasi: User memiliki banyak riwayat presensi karyawan/magang (One-to-Many / HasMany).
     */
    public function presensiKaryawans(): HasMany
    {
        return $this->hasMany(PresensiKaryawan::class, 'user_id');
    }

    /**
     * Alias relasi presensi karyawan untuk singular.
     */
    public function presensiKaryawan(): HasMany
    {
        return $this->hasMany(PresensiKaryawan::class, 'user_id');
    }

    /**
     * Relasi: User memiliki banyak riwayat presensi lembur dan kehadiran rapat.
     */
    public function presensiLemburs(): HasMany
    {
        return $this->hasMany(PresensiLembur::class, 'user_id');
    }

    /**
     * Relasi: User memiliki banyak item payroll penggajian multi-peran.
     */
    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class, 'user_id');
    }

    /**
     * Relasi: User memiliki banyak penugasan jadwal kerja harian (WFO/WFH).
     */
    public function jadwalKerjaKaryawans(): HasMany
    {
        return $this->hasMany(JadwalKerjaKaryawan::class, 'user_id');
    }

    /**
     * Dapatkan jadwal kerja karyawan pada tanggal tertentu.
     */
    public function jadwalKerjaPadaTanggal(string|\DateTimeInterface $tanggal): ?JadwalKerjaKaryawan
    {
        $dateStr = $tanggal instanceof \DateTimeInterface ? $tanggal->format('Y-m-d') : (string) $tanggal;

        return $this->jadwalKerjaKaryawans()->whereDate('tanggal', $dateStr)->first();
    }

    /**
     * Mendefinisikan casting (konversi tipe data) untuk atribut tertentu.
     * Cast ini otomatis diterapkan saat membaca/menulis nilai atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', // Otomatis dikonversi ke Carbon instance
            'password' => 'hashed',            // Otomatis di-hash saat di-set (tanpa bcrypt manual)
            'honor_harian' => 'float',
        ];
    }

    /**
     * Accessor: Mengembalikan status aktif pengguna dengan dukungan backward compatibility.
     *
     * Accessor ini menangani kasus di mana database LAMA belum memiliki kolom 'is_active'.
     * Daripada error, sistem menganggap semua pengguna aktif jika kolom tidak ada.
     *
     * SIDANG FAQ:
     *   Q: Apa itu Accessor di Eloquent?
     *   A: Accessor adalah method yang otomatis dipanggil saat mengakses atribut model.
     *      Format nama: get{NamaAtribut}Attribute. Nilai yang di-return itulah yang
     *      akan dilihat oleh kode yang mengakses $user->is_active.
     *
     *   Q: Mengapa perlu cek Schema::hasColumn?
     *   A: Untuk kompatibilitas dengan database versi lama yang mungkin belum
     *      memiliki kolom tersebut. Ini menghindari error saat sistem di-upgrade.
     *
     * @param  mixed  $value  Nilai mentah dari database
     * @return bool
     */
    public function getIsActiveAttribute($value)
    {
        if ($value === null) {
            return true;
        }

        // Cast ke boolean: 1 = true (aktif), 0 = false (nonaktif)
        return (bool) $value;
    }

    /**
     * Accessor: Alias untuk nama_lengkap (kompatibilitas kode yang memanggil $user->name).
     */
    public function getNameAttribute(): ?string
    {
        return $this->attributes['nama_lengkap'] ?? null;
    }

    /**
     * Accessor: Mengembalikan URL foto profil dengan backward compatibility.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        if (str_starts_with($this->foto, 'http://') || str_starts_with($this->foto, 'https://')) {
            return $this->foto;
        }

        if (str_starts_with($this->foto, 'storage/')) {
            return asset($this->foto);
        }

        if (file_exists(public_path($this->foto))) {
            return asset($this->foto);
        }

        return asset('storage/'.ltrim($this->foto, '/'));
    }

    /**
     * Relasi ke Push Subscription perangkat pengguna.
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class, 'user_id');
    }

    /**
     * Dapatkan nomor WhatsApp kontak admin resmi (Single Source of Truth).
     *
     * Alur Prioritas:
     * 1. Mengambil nomor HP dari akun admin aktif yang terdaftar di sistem database.
     * 2. Jika tidak ada admin / nomor HP admin kosong, menggunakan nomor dari config/fallback.
     *
     * @return string Nomor WhatsApp terformat internasional (diawali 62)
     */
    public static function getAdminWaContact(): string
    {
        // 1. Prioritas Utama: Akun Admin aktif di database sistem
        $activeAdmin = self::where('role', 'admin')
            ->where('is_active', 1)
            ->whereNotNull('no_hp')
            ->where('no_hp', '!=', '')
            ->orderBy('id', 'asc')
            ->first();

        if ($activeAdmin && ! empty($activeAdmin->no_hp)) {
            return self::formatWhatsappNumber($activeAdmin->no_hp);
        }

        // 2. Fallback: Konfigurasi app.admin_wa (dari .env ADMIN_WA) atau default PKBM Pikat
        $configWa = config('app.admin_wa', '6285156452939');

        return self::formatWhatsappNumber((string) $configWa);
    }

    /**
     * Dapatkan seluruh daftar kontak admin yang aktif (berguna untuk opsi multi-admin).
     *
     * @return Collection<int, array{id: int, nama: string, no_hp: string, wa_number: string}>
     */
    public static function getActiveAdminContacts(): Collection
    {
        return self::where('role', 'admin')
            ->where('is_active', 1)
            ->whereNotNull('no_hp')
            ->where('no_hp', '!=', '')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($admin) {
                return [
                    'id' => $admin->id,
                    'nama' => $admin->nama_lengkap ?? $admin->name,
                    'no_hp' => $admin->no_hp,
                    'wa_number' => self::formatWhatsappNumber($admin->no_hp),
                ];
            });
    }

    /**
     * Format nomor HP lokal Indonesia (08...) ke format WhatsApp internasional (628...).
     */
    public static function formatWhatsappNumber(?string $phone): string
    {
        if (empty($phone)) {
            return '6285156452939';
        }

        $cleaned = preg_replace('/[^0-9]/', '', (string) $phone);
        if (str_starts_with($cleaned, '0')) {
            $cleaned = '62'.substr($cleaned, 1);
        } elseif (str_starts_with($cleaned, '8')) {
            $cleaned = '62'.$cleaned;
        }

        return $cleaned;
    }

    /**
     * Menentukan apakah fitur Quick Login diizinkan dan aktif pada aplikasi.
     *
     * Prioritas evaluasi:
     * 1. Jika konfigurasi/env APP_QUICK_LOGIN diatur secara eksplisit: ikuti nilai boolean tersebut (true/false).
     * 2. Jika bernilai null (belum diatur di .env): default aktif hanya di lingkungan local atau testing, atau saat APP_DEBUG aktif.
     */
    public static function isQuickLoginEnabled(): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        $configured = config('auth.quick_login') ?? config('auth.quick_login_enabled');

        if ($configured !== null) {
            return filter_var($configured, FILTER_VALIDATE_BOOLEAN);
        }

        $envVal = env('APP_QUICK_LOGIN');
        if ($envVal !== null) {
            return filter_var($envVal, FILTER_VALIDATE_BOOLEAN);
        }

        return app()->environment('local', 'testing');
    }
}
