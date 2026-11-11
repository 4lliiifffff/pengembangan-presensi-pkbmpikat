<?php

namespace Tests\Feature;

use App\Models\JenjangPaket;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\PresensiMandiriMurid;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use App\Services\SimpikatAuthService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceIntegrityGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_murid_mandiri_checkin_per_day_is_blocked_by_database(): void
    {
        $murid = $this->createMurid();

        PresensiMandiriMurid::create([
            'murid_id' => $murid->id,
            'tgl_presensi' => '2026-11-11',
            'jam_masuk' => '09:00:00',
            'foto_masuk' => 'presensi_murid/test/a.jpg',
            'status' => 'hadir',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        PresensiMandiriMurid::create([
            'murid_id' => $murid->id,
            'tgl_presensi' => '2026-11-11',
            'jam_masuk' => '10:00:00',
            'foto_masuk' => 'presensi_murid/test/b.jpg',
            'status' => 'hadir',
        ]);
    }

    public function test_duplicate_karyawan_presensi_per_day_is_blocked_by_database(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        PresensiKaryawan::create([
            'user_id' => $user->id,
            'tgl_presensi' => '2026-11-11',
            'jam_mulai' => '09:00:00',
            'foto_mulai' => 'presensi_karyawan/test/a.jpg',
            'status' => 'hadir',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        PresensiKaryawan::create([
            'user_id' => $user->id,
            'tgl_presensi' => '2026-11-11',
            'jam_mulai' => '10:00:00',
            'foto_mulai' => 'presensi_karyawan/test/b.jpg',
            'status' => 'hadir',
        ]);
    }

    public function test_tutor_presensi_same_session_duplicate_is_blocked_but_multi_sesi_same_day_allowed(): void
    {
        $user = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Tutor Uji',
            'email' => 'tutor.uji@pkbmpikat.com',
            'nik' => 'TUTORUJI001',
        ]);
        $murid = $this->createMurid();

        // Sesi pertama pagi
        Presensi::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $murid->id,
            'tgl_presensi' => '2026-11-11',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
            'foto_mulai' => 'a.jpg',
            'foto_selesai' => 'b.jpg',
            'status' => 'hadir',
        ]);

        // Sesi kedua sore di hari yang sama untuk murid yang sama: BOLEH (multi-sesi)
        Presensi::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $murid->id,
            'tgl_presensi' => '2026-11-11',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:00:00',
            'foto_mulai' => 'c.jpg',
            'foto_selesai' => 'd.jpg',
            'status' => 'hadir',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        // Duplikat eksak (tutor + murid + tanggal + jam_mulai identik): DIBLOKIR
        Presensi::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $murid->id,
            'tgl_presensi' => '2026-11-11',
            'jam_mulai' => '09:00:00',
            'foto_mulai' => 'dup.jpg',
            'status' => 'hadir',
        ]);
    }

    public function test_sso_verification_fails_closed_when_secret_is_not_configured(): void
    {
        config(['auth.simpikat_sso.secret' => null]);

        $app = app();

        try {
            $app->instance('env', 'production');
            $service = app(SimpikatAuthService::class);

            // Verifikasi: fail closed (token apa pun ditolak tanpa secret).
            $this->assertNull($service->verifySsoToken('abc.def'));

            // Generasi: gagal aman pada production tanpa secret terkonfigurasi.
            $this->expectException(\RuntimeException::class);
            $service->generateSsoToken('user@pkbmpikat.com');
        } finally {
            $app->instance('env', 'testing');
        }
    }

    protected function createMurid(): Siswa
    {
        $jp = JenjangPaket::firstOrCreate(['kode' => 'paket_c'], ['nama_jenjang' => 'Paket C', 'status' => 'aktif']);
        $kls = Kelas::firstOrCreate(['nama_kelas' => 'Paket C - Kelas 10'], ['jenjang_paket_id' => $jp->id, 'tingkat' => '10']);

        return Siswa::create([
            'no_absen' => 'SWGUARD01',
            'nama_siswa' => 'Murid Guard Test',
            'nama_wali' => 'Wali Guard',
            'no_hp' => '081234567890',
            'kelas_id' => $kls->id,
            'status_siswa' => 'aktif',
            'is_abk' => false,
        ]);
    }
}
