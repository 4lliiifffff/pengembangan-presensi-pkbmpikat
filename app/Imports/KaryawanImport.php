<?php

namespace App\Imports;

use App\Models\JenjangPaket;
use App\Models\Kelas;
use App\Models\Magang;
use App\Models\Murid;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KaryawanImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    public array $roleStats = [
        'admin' => 0,
        'kepala_sekolah' => 0,
        'tutor' => 0,
        'magang' => 0,
        'murid' => 0,
    ];

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            static $defaultPasswordHash = null;
            $defaultPasswordHash ??= Hash::make('password123');

            foreach ($rows as $row) {
                // Ekstraksi nilai dengan fallback fleksibel pada berbagai variasi nama header
                $nik = trim((string) (
                    $row['nik_nip_nuptk_wajib']
                    ?? $row['nik_nomor_induk_kependudukan_wajib']
                    ?? $row['nik']
                    ?? $row['nip']
                    ?? ''
                ));

                $namaLengkap = trim((string) (
                    $row['nama_lengkap_beserta_gelar_wajib']
                    ?? $row['nama_lengkap']
                    ?? $row['nama']
                    ?? ''
                ));

                if (! $nik || ! $namaLengkap) {
                    $this->skippedCount++;

                    continue;
                }

                $username = trim((string) (
                    $row['username_login_opsional_default_nik']
                    ?? $row['username']
                    ?? $row['nama_pengguna']
                    ?? ''
                ));
                if (empty($username)) {
                    $username = $nik;
                }

                $email = trim((string) (
                    $row['alamat_email_resmi_opsional']
                    ?? $row['email_aktif_opsional']
                    ?? $row['email']
                    ?? ''
                ));

                $noHp = trim((string) (
                    $row['nomor_whatsapp_hp_wajib']
                    ?? $row['nomor_whatsapp_hp']
                    ?? $row['no_hp']
                    ?? $row['telepon']
                    ?? '081234567890'
                ));

                $rawRole = strtolower(trim((string) (
                    $row['peran_role_admin_tutor_kepala_sekolah_magang_murid_wajib']
                    ?? $row['peran_role_tutor_admin_kepala_sekolah_wajib']
                    ?? $row['role']
                    ?? $row['peran']
                    ?? 'tutor'
                )));

                $role = match ($rawRole) {
                    'admin', 'administrator', 'staf', 'tu' => 'admin',
                    'kepala_sekolah', 'kepsek', 'pimpinan' => 'kepala_sekolah',
                    'magang', 'pkl', 'mahasiswa' => 'magang',
                    'murid', 'siswa', 'peserta_didik' => 'murid',
                    default => 'tutor',
                };

                $rawStatus = strtolower(trim((string) (
                    $row['status_akun_aktif_nonaktif_default_aktif']
                    ?? $row['status']
                    ?? 'aktif'
                )));
                $isActive = ! in_array($rawStatus, ['nonaktif', 'non_aktif', 'non-aktif', '0', 'false', 'blokir']);

                $rawPassword = trim((string) (
                    $row['password_akun_kosongkan_jika_default_password123']
                    ?? $row['password_akun_kosongkan_jika_default_nik']
                    ?? $row['password']
                    ?? ''
                ));
                $passwordHash = $rawPassword ? Hash::make($rawPassword) : $defaultPasswordHash;

                $keterangan = trim((string) (
                    $row['keterangan_tambahan_asal_instansi_magang_nis_murid']
                    ?? $row['keterangan']
                    ?? ''
                ));

                // Generate Email Resmi jika kosong
                if (empty($email)) {
                    if ($role === 'murid') {
                        $nisCandidate = ! empty($keterangan) && preg_match('/^\d{8}$/', $keterangan) ? $keterangan : null;
                        $email = Murid::generateOfficialEmail($namaLengkap, $nisCandidate);
                    } else {
                        $cleanUser = strtolower(preg_replace('/[^a-zA-Z0-9\.]/', '', $username));
                        $email = "{$cleanUser}@pkbmpikat.com";
                    }
                }

                // Cari atau Update User
                $user = User::where('nik', $nik)
                    ->orWhere('username', $username)
                    ->orWhere('email', $email)
                    ->first();

                if ($user) {
                    $user->update([
                        'nama_lengkap' => $namaLengkap,
                        'name' => $namaLengkap,
                        'username' => $username,
                        'nik' => $nik,
                        'email' => $email,
                        'no_hp' => $noHp,
                        'role' => $role,
                        'is_active' => $isActive,
                    ]);
                    $this->updatedCount++;
                } else {
                    $user = User::create([
                        'username' => $username,
                        'nik' => $nik,
                        'nama_lengkap' => $namaLengkap,
                        'name' => $namaLengkap,
                        'email' => $email,
                        'no_hp' => $noHp,
                        'role' => $role,
                        'password' => $passwordHash,
                        'is_active' => $isActive,
                    ]);
                    $this->importedCount++;
                }

                if (isset($this->roleStats[$role])) {
                    $this->roleStats[$role]++;
                }

                // ── SINKRONISASI DOMAIN BERDASARKAN ROLE ──
                if ($role === 'tutor') {
                    Tutor::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'nik' => $nik,
                            'nama_lengkap' => $namaLengkap,
                            'email' => $email,
                            'no_hp' => $noHp,
                        ]
                    );
                } elseif ($role === 'magang') {
                    $instansi = ! empty($keterangan) ? $keterangan : 'Politeknik Negeri Subang';
                    Magang::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'nim_nisn' => $nik,
                            'nama_lengkap' => $namaLengkap,
                            'no_hp' => $noHp,
                            'asal_instansi' => $instansi,
                            'jurusan' => 'Magang PKBM Pikat',
                            'jurusan_prodi' => 'Magang PKBM Pikat',
                            'status' => $isActive ? 'aktif' : 'selesai',
                            'tgl_mulai' => now()->startOfMonth()->toDateString(),
                            'tgl_selesai' => now()->addMonths(6)->endOfMonth()->toDateString(),
                        ]
                    );
                } elseif ($role === 'murid') {
                    $murid = $user->murid ?? $user->siswa;
                    $nis = (! empty($keterangan) && preg_match('/^\d{8}$/', $keterangan))
                        ? $keterangan
                        : ($murid?->nis ?: Murid::buatNomorInduk());

                    if ($murid) {
                        $murid->updateQuietly([
                            'nama_murid' => $namaLengkap,
                            'no_hp' => $noHp,
                            'nis' => $nis,
                            'nik' => $nik,
                            'status_murid' => $isActive ? 'aktif' : 'nonaktif',
                        ]);
                    } else {
                        $maxAbsen = (int) Murid::selectRaw('MAX(CAST(no_absen AS UNSIGNED)) as max_absen')->value('max_absen');
                        if ($maxAbsen <= 0) {
                            $maxAbsen = Murid::count();
                        }
                        $nextAbsen = $maxAbsen + 1;
                        while (Murid::where('no_absen', (string) $nextAbsen)->exists()) {
                            $nextAbsen++;
                        }

                        $namaDepan = explode(' ', trim($namaLengkap))[0] ?? 'Murid';
                        $defaultKelasId = Kelas::first()?->id;
                        if (! $defaultKelasId) {
                            $jpId = JenjangPaket::firstOrCreate(
                                ['kode' => 'paket_a'],
                                ['nama_jenjang' => 'Paket A', 'status' => 'aktif']
                            )->id;
                            $defaultKelasId = Kelas::firstOrCreate(
                                ['nama_kelas' => 'Paket A - Kelas 1'],
                                ['jenjang_paket_id' => $jpId, 'tingkat' => '1']
                            )->id;
                        }

                        Murid::create([
                            'user_id' => $user->id,
                            'no_absen' => (string) $nextAbsen,
                            'nama_murid' => $namaLengkap,
                            'nama_wali' => 'Bpk/Ibu Wali '.$namaDepan,
                            'no_hp' => $noHp,
                            'kelas_id' => $defaultKelasId,
                            'nis' => $nis,
                            'nik' => $nik,
                            'status_murid' => $isActive ? 'aktif' : 'nonaktif',
                        ]);
                    }
                }
            }
        });
    }
}
